class Auth {
    
    static async login(email, password) {
        try {
            const response = await API.post(API_ENDPOINTS.login, { email, password });

            if (response.success) {
                
                localStorage.setItem('user', JSON.stringify(response.user));
                localStorage.setItem('loginTime', Date.now());
                return response.user;
            } else {
                throw new Error(response.error || 'Login failed');
            }
        } catch (error) {
            console.error('Login error:', error);
            throw error;
        }
    }

    static async register(userData) {
        try {
            const response = await API.post(API_ENDPOINTS.register, userData);
            return response;
        } catch (error) {
            console.error('Registration error:', error);
            throw error;
        }
    }

    static async logout() {
        try {
            
            await API.post(API_ENDPOINTS.logout);
        } catch (error) {
            console.error('Logout error:', error);
        } finally {
            
            localStorage.removeItem('user');
            localStorage.removeItem('loginTime');

            window.location.href = '/DB project/frontend/login.html';
        }
    }

    static getUser() {
        const userStr = localStorage.getItem('user');
        if (!userStr) return null;

        try {
            return JSON.parse(userStr);
        } catch (error) {
            console.error('Error parsing user data:', error);
            return null;
        }
    }

    static isAuthenticated() {
        const user = this.getUser();
        const loginTime = localStorage.getItem('loginTime');

        if (!user || !loginTime) {
            return false;
        }

        const elapsed = Date.now() - parseInt(loginTime);
        if (elapsed > APP_CONFIG.sessionTimeout) {
            this.logout();
            return false;
        }

        return true;
    }

    static requireAuth() {
        if (!this.isAuthenticated()) {
            const currentPage = window.location.pathname;
            sessionStorage.setItem('redirectAfterLogin', currentPage);
            window.location.href = '/DB project/frontend/login.html';
        }
    }

    static isAdmin() {
        const user = this.getUser();
        return user && (user.Role === 'SuperAdmin' || user.Role === 'Admin');
    }

    static requireAdmin() {
        this.requireAuth();

        if (!this.isAdmin()) {
            showToast('Access denied. Admin privileges required.', 'error');
            window.location.href = '/DB project/frontend/dashboard.html';
        }
    }

    static getRedirectUrl() {
        const redirect = sessionStorage.getItem('redirectAfterLogin');
        sessionStorage.removeItem('redirectAfterLogin');
        return redirect || '/DB project/frontend/dashboard.html';
    }

    static updateUser(userData) {
        const currentUser = this.getUser();
        const updatedUser = { ...currentUser, ...userData };
        localStorage.setItem('user', JSON.stringify(updatedUser));
    }

    static async checkSession() {
        try {
            const response = await API.get(API_ENDPOINTS.checkSession);
            if (!response.success) {
                this.logout();
                return false;
            }
            return true;
        } catch (error) {
            console.error('Session check error:', error);
            this.logout();
            return false;
        }
    }
}
