<?php

return [
    'method_created' => 'Payment method added.',
    'method_updated' => 'Payment method updated.',
    'method_not_found' => 'Payment method not found.',

    'method_not_available' => 'This payment method is not available right now.',
    'package_not_on_sale' => 'This package is not on sale.',
    'proof_required' => 'Upload the payment proof before sending the request.',
    'proof_not_found' => 'This request has no payment proof.',
    'pending_exists' => 'You already have a pending request for this package.',
    'coupon_unavailable' => 'Coupons are not available yet; remove the code and send the request.',
    'request_submitted' => 'Your purchase request was sent and is waiting for review.',
    'request_not_found' => 'Purchase request not found.',
    'already_reviewed' => 'This request has already been reviewed.',
    'approved' => 'The request was approved; the subscription and the invoice were issued.',
    'rejected' => 'The request was rejected and the user was told why.',

    'notification_approved' => 'Your payment for :package was approved. Invoice :number.',
    'notification_approved_subject' => 'Your payment was confirmed',
    'notification_approved_line' => 'We approved your payment for :package and the subscription is in your account.',
    'notification_approved_invoice' => 'Invoice number: :number.',
    'notification_approved_total' => 'Amount paid: :total :currency.',

    'notification_rejected' => 'Your purchase request was rejected. Reason: :reason',
    'notification_rejected_subject' => 'Your purchase request was rejected',
    'notification_rejected_line' => 'We reviewed the payment proof you sent and could not confirm it.',
    'notification_rejected_reason' => 'Reason: :reason',
    'notification_rejected_retry' => 'You can send a new request at any time.',

    'invoice_title' => 'Invoice',
    'invoice_number' => 'Invoice number',
    'invoice_date' => 'Issued on',
    'invoice_user' => 'Customer',
    'invoice_package' => 'Package',
    'invoice_item' => 'Description',
    'invoice_amount' => 'Amount',
    'invoice_price' => 'Package price',
    'invoice_discount' => 'Coupon discount',
    'invoice_total' => 'Total',
    'invoice_signature' => 'Signature',
    'invoice_not_found' => 'Invoice not found.',
];
