var BASE = 'http://localhost:5000';

function getToken() {
  return localStorage.getItem('token');
}

function setToken(t) {
  localStorage.setItem('token', t);
}

function clearToken() {
  localStorage.removeItem('token');
  localStorage.removeItem('admin_user');
}

function getAdminUser() {
  try {
    return JSON.parse(localStorage.getItem('admin_user') || 'null');
  } catch (err) {
    return null;
  }
}

function setAdminUser(user) {
  if (user) localStorage.setItem('admin_user', JSON.stringify(user));
}

function request(path, opts) {
  opts = opts || {};
  var headers = opts.headers || {};
  var token = getToken();
  if (token) headers['Authorization'] = 'Bearer ' + token;
  if (opts.body && !headers['Content-Type']) headers['Content-Type'] = 'application/json';
  return fetch(BASE + path, {
    method: opts.method || 'GET',
    headers: headers,
    body: opts.body ? (typeof opts.body === 'string' ? opts.body : JSON.stringify(opts.body)) : undefined
  }).then(function (r) {
    return r.json().catch(function () {
      return { success: false, message: 'Unexpected server response' };
    });
  });
}

export { BASE, getToken, setToken, clearToken, getAdminUser, setAdminUser, request };
