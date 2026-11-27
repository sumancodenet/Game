import express from 'express';
import { handleEasyPayCallback } from '../services/webhookHandler.js';

var router = express.Router();

// EasyPay webhook + callback endpoint.
// Configure this public HTTPS URL per website in the EasyPay dashboard (callback/webhook URL).
// Receives both "payment.submitted" and "payment.status" events. Returns 200 OK within 10s.
router.post('/easypay', function(req, res) {
  handleEasyPayCallback(req.body || {}, res);
});

export default router;
