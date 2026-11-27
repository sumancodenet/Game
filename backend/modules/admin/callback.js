import express from 'express';
import { handleEasyPayCallback } from '../../services/webhookHandler.js';

var router = express.Router();

// EasyPay signed status callback (admin approve/reject -> payment.status).
// Kept for backward compatibility; same logic as /api/webhook/easypay.
router.post('/easypay', function(req, res) {
  handleEasyPayCallback(req.body || {}, res);
});

export default router;
