const API_BASE = '/api/v1';
const TOKEN_KEY = 'chatbot_token';

function getToken() {
    return localStorage.getItem(TOKEN_KEY);
}

function setToken(token) {
    localStorage.setItem(TOKEN_KEY, token);
}

function removeToken() {
    localStorage.removeItem(TOKEN_KEY);
}

function isAuthenticated() {
    return !!getToken();
}

async function apiCall(endpoint, method = 'GET', data = null) {
    const url = `${API_BASE}${endpoint}`;
    const token = getToken();

    const options = {
        method: method,
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    };

    if (token) {
        options.headers['Authorization'] = `Bearer ${token}`;
    }

    if (data && (method === 'POST' || method === 'PUT' || method === 'PATCH')) {
        options.body = JSON.stringify(data);
    }

    const response = await fetch(url, options);
    const contentType = response.headers.get('content-type');
    
    if (!contentType || !contentType.includes('application/json')) {
        if (response.status === 401) {
            removeToken();
            window.location.href = '/login';
            throw new Error('Unauthorized');
        }
        throw new Error('Invalid response');
    }

    const result = await response.json();

    if (response.status === 401) {
        removeToken();
        window.location.href = '/login';
        throw new Error('Unauthorized');
    }

    if (!response.ok) {
        throw result;
    }

    return result;
}

async function apiCallForm(endpoint, formData, method = 'POST') {
    const url = `${API_BASE}${endpoint}`;
    const token = getToken();

    const options = {
        method: method,
        headers: {
            'Accept': 'application/json'
        },
        body: formData
    };

    if (token) {
        options.headers['Authorization'] = `Bearer ${token}`;
    }

    const response = await fetch(url, options);
    const result = await response.json();

    if (!response.ok) {
        throw result;
    }

    return result;
}

function showLoading() {
    Swal.fire({
        title: 'جاري التحميل...',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
}

function hideLoading() {
    Swal.close();
}

function showError(message) {
    Swal.fire({
        icon: 'error',
        title: 'خطأ',
        text: message,
        confirmButtonText: 'حسناً'
    });
}

function showSuccess(message) {
    Swal.fire({
        icon: 'success',
        title: 'تم',
        text: message,
        confirmButtonText: 'حسناً',
        timer: 2000
    });
}

function showConfirm(title, message) {
    return Swal.fire({
        icon: 'question',
        title: title,
        text: message,
        showCancelButton: true,
        confirmButtonText: 'نعم',
        cancelButtonText: 'لا'
    });
}

if (!getToken() && !window.location.pathname.includes('login') && !window.location.pathname.includes('register')) {
    window.location.href = '/login';
}