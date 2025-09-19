<?php
/**
 * M-Pesa Payment API Endpoints
 */

switch ($method) {
    case 'POST':
        switch ($action) {
            case 'callback':
                handleMpesaCallback();
                break;
                
            case 'initiate':
                handleInitiatePayment();
                break;
                
            case 'query':
                handleQueryPayment();
                break;
                
            default:
                jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
        }
        break;
        
    case 'GET':
        switch ($action) {
            case 'status':
                handleGetPaymentStatus();
                break;
                
            default:
                jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
        }
        break;
        
    default:
        jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

function handleMpesaCallback() {
    try {
        // Get the callback data
        $callbackData = json_decode(file_get_contents('php://input'), true);
        
        // Log the callback for debugging
        error_log("M-Pesa Callback: " . json_encode($callbackData));
        
        if (!$callbackData) {
            jsonResponse(['success' => false, 'message' => 'Invalid callback data'], 400);
        }
        
        $stkCallback = $callbackData['Body']['stkCallback'] ?? null;
        
        if (!$stkCallback) {
            jsonResponse(['success' => false, 'message' => 'Invalid STK callback structure'], 400);
        }
        
        $checkoutRequestID = $stkCallback['CheckoutRequestID'];
        $resultCode = $stkCallback['ResultCode'];
        $resultDesc = $stkCallback['ResultDesc'];
        
        // Find the contribution record
        $record = fetchOne("
            SELECT cr.*, c.family_id, c.title 
            FROM contribution_records cr 
            JOIN contributions c ON cr.contribution_id = c.id 
            WHERE cr.payment_reference = ?
        ", [$checkoutRequestID]);
        
        if (!$record) {
            error_log("M-Pesa callback: Payment record not found for CheckoutRequestID: " . $checkoutRequestID);
            jsonResponse(['success' => true, 'message' => 'Payment processed'], 200);
        }
        
        if ($resultCode == 0) {
            // Payment successful
            $callbackMetadata = $stkCallback['CallbackMetadata']['Item'] ?? [];
            
            $amount = null;
            $mpesaReceiptNumber = null;
            $transactionDate = null;
            $phoneNumber = null;
            
            foreach ($callbackMetadata as $item) {
                switch ($item['Name']) {
                    case 'Amount':
                        $amount = $item['Value'];
                        break;
                    case 'MpesaReceiptNumber':
                        $mpesaReceiptNumber = $item['Value'];
                        break;
                    case 'TransactionDate':
                        $transactionDate = $item['Value'];
                        break;
                    case 'PhoneNumber':
                        $phoneNumber = $item['Value'];
                        break;
                }
            }
            
            // Update contribution record
            executeQuery("
                UPDATE contribution_records 
                SET payment_status = 'completed', 
                    verified_at = NOW(),
                    notes = CONCAT(COALESCE(notes, ''), '\nM-Pesa Receipt: ', ?)
                WHERE id = ?
            ", [$mpesaReceiptNumber, $record['id']]);
            
            // Update contribution total
            executeQuery("
                UPDATE contributions 
                SET current_amount = current_amount + ? 
                WHERE id = ?
            ", [$amount, $record['contribution_id']]);
            
            // Log transaction
            executeQuery("
                INSERT INTO transactions (
                    family_id, user_id, transaction_type, amount, currency,
                    description, reference_type, reference_id, payment_method,
                    payment_reference, status, processed_at
                ) VALUES (?, ?, 'contribution', ?, 'KES', ?, 'contribution', ?, 'mpesa', ?, 'completed', NOW())
            ", [
                $record['family_id'],
                $record['user_id'],
                $amount,
                'M-Pesa payment for ' . $record['title'],
                $record['contribution_id'],
                $mpesaReceiptNumber
            ]);
            
            // Log activity
            Auth::logActivity($record['user_id'], $record['family_id'], 'payment_completed', 
                            'contribution', $record['contribution_id'], 
                            "M-Pesa payment completed: KES {$amount}");
            
            // Send notification
            createNotification(
                $record['user_id'],
                $record['family_id'],
                'payment',
                'Payment Successful',
                "Your M-Pesa payment of KES {$amount} for '{$record['title']}' was successful",
                $record['contribution_id']
            );
            
            // Notify contribution creator
            $contribution = fetchOne("SELECT created_by FROM contributions WHERE id = ?", 
                                   [$record['contribution_id']]);
            
            if ($contribution && $contribution['created_by'] != $record['user_id']) {
                createNotification(
                    $contribution['created_by'],
                    $record['family_id'],
                    'contribution',
                    'New Contribution Received',
                    "KES {$amount} contribution received for '{$record['title']}'",
                    $record['contribution_id']
                );
            }
            
        } else {
            // Payment failed
            executeQuery("
                UPDATE contribution_records 
                SET payment_status = 'failed',
                    notes = CONCAT(COALESCE(notes, ''), '\nM-Pesa Error: ', ?)
                WHERE id = ?
            ", [$resultDesc, $record['id']]);
            
            // Send notification
            createNotification(
                $record['user_id'],
                $record['family_id'],
                'payment',
                'Payment Failed',
                "Your M-Pesa payment for '{$record['title']}' failed: {$resultDesc}",
                $record['contribution_id']
            );
        }
        
        // Always return success to M-Pesa
        jsonResponse(['success' => true, 'message' => 'Callback processed'], 200);
        
    } catch (Exception $e) {
        error_log("M-Pesa callback error: " . $e->getMessage());
        jsonResponse(['success' => true, 'message' => 'Callback processed'], 200);
    }
}

function handleInitiatePayment() {
    Auth::requireFamilyAccess();
    global $input;
    
    if (empty($input['phone']) || empty($input['amount']) || empty($input['contribution_id'])) {
        jsonResponse(['success' => false, 'message' => 'Phone, amount, and contribution ID are required'], 400);
    }
    
    try {
        $familyId = $_SESSION['family_id'];
        $userId = $_SESSION['user_id'];
        
        // Verify contribution exists
        $contribution = fetchOne("
            SELECT * FROM contributions 
            WHERE id = ? AND family_id = ? AND status = 'active'
        ", [$input['contribution_id'], $familyId]);
        
        if (!$contribution) {
            jsonResponse(['success' => false, 'message' => 'Contribution not found'], 404);
        }
        
        $phone = $input['phone'];
        $amount = (float)$input['amount'];
        
        // Validate phone number format
        if (!preg_match('/^254[17]\d{8}$/', $phone)) {
            // Try to format the phone number
            $phone = preg_replace('/[^0-9]/', '', $phone);
            if (preg_match('/^0([17]\d{8})$/', $phone, $matches)) {
                $phone = '254' . $matches[1];
            } elseif (preg_match('/^([17]\d{8})$/', $phone)) {
                $phone = '254' . $phone;
            } else {
                jsonResponse(['success' => false, 'message' => 'Invalid phone number format'], 400);
            }
        }
        
        // Initiate M-Pesa payment
        $reference = 'CONTRIB_' . $input['contribution_id'] . '_' . time();
        $description = "Contribution to " . $contribution['title'];
        
        $mpesaResult = initiateMpesaPayment($phone, $amount, $reference, $description);
        
        if (!$mpesaResult || !isset($mpesaResult['CheckoutRequestID'])) {
            jsonResponse(['success' => false, 'message' => 'Failed to initiate M-Pesa payment'], 500);
        }
        
        // Create contribution record
        $query = "
            INSERT INTO contribution_records (
                contribution_id, user_id, amount, currency, payment_method,
                payment_reference, payment_status, notes, payment_date
            ) VALUES (?, ?, ?, 'KES', 'mpesa', ?, 'pending', ?, NOW())
        ";
        
        executeQuery($query, [
            $input['contribution_id'],
            $userId,
            $amount,
            $mpesaResult['CheckoutRequestID'],
            "M-Pesa payment initiated for phone: " . $phone
        ]);
        
        $recordId = getLastInsertId();
        
        jsonResponse([
            'success' => true,
            'message' => 'M-Pesa payment initiated successfully',
            'checkout_request_id' => $mpesaResult['CheckoutRequestID'],
            'record_id' => $recordId
        ]);
        
    } catch (Exception $e) {
        error_log("Initiate M-Pesa payment error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to initiate payment'], 500);
    }
}

function handleQueryPayment() {
    Auth::requireFamilyAccess();
    global $input;
    
    if (empty($input['checkout_request_id'])) {
        jsonResponse(['success' => false, 'message' => 'Checkout request ID is required'], 400);
    }
    
    try {
        // Get access token
        $token = getMpesaAccessToken();
        if (!$token) {
            jsonResponse(['success' => false, 'message' => 'Failed to get M-Pesa access token'], 500);
        }
        
        $url = 'https://sandbox.safaricom.co.ke/mpesa/stkpushquery/v1/query';
        $timestamp = date('YmdHis');
        $password = base64_encode(MPESA_SHORTCODE . MPESA_PASSKEY . $timestamp);
        
        $data = [
            'BusinessShortCode' => MPESA_SHORTCODE,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'CheckoutRequestID' => $input['checkout_request_id']
        ];
        
        $headers = [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json'
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        $result = json_decode($response, true);
        
        jsonResponse([
            'success' => true,
            'query_result' => $result
        ]);
        
    } catch (Exception $e) {
        error_log("Query M-Pesa payment error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to query payment status'], 500);
    }
}

function handleGetPaymentStatus() {
    Auth::requireFamilyAccess();
    global $id;
    
    if (empty($id)) {
        jsonResponse(['success' => false, 'message' => 'Record ID is required'], 400);
    }
    
    try {
        $userId = $_SESSION['user_id'];
        
        $record = fetchOne("
            SELECT cr.*, c.title 
            FROM contribution_records cr 
            JOIN contributions c ON cr.contribution_id = c.id 
            WHERE cr.id = ? AND cr.user_id = ?
        ", [$id, $userId]);
        
        if (!$record) {
            jsonResponse(['success' => false, 'message' => 'Payment record not found'], 404);
        }
        
        jsonResponse([
            'success' => true,
            'payment' => [
                'id' => $record['id'],
                'amount' => $record['amount'],
                'currency' => $record['currency'],
                'status' => $record['payment_status'],
                'payment_method' => $record['payment_method'],
                'payment_reference' => $record['payment_reference'],
                'payment_date' => $record['payment_date'],
                'verified_at' => $record['verified_at'],
                'contribution_title' => $record['title']
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Get payment status error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to get payment status'], 500);
    }
}
?>