import jwt from 'jsonwebtoken';

function authRequired(req, res, next) {
  var header = req.headers['authorization'] || req.headers['Authorization'];
  if (!header) {
    return res.status(401).json({ success: false, message: 'No token provided' });
  }
  var parts = header.split(' ');
  var token = parts.length === 2 ? parts[1] : parts[0];
  try {
    var decoded = jwt.verify(token, process.env.JWT_SECRET);
    req.user = decoded;
    next();
  } catch (e) {
    return res.status(401).json({ success: false, message: 'Invalid or expired token' });
  }
}

function adminRequired(req, res, next) {
  authRequired(req, res, function() {
    if (!req.user || req.user.role !== 'admin') {
      return res.status(403).json({ success: false, message: 'Admin access required' });
    }
    next();
  });
}

function userRequired(req, res, next) {
  authRequired(req, res, function() {
    if (!req.user || req.user.role !== 'user') {
      return res.status(403).json({ success: false, message: 'User access required' });
    }
    next();
  });
}

export { authRequired, adminRequired, userRequired };