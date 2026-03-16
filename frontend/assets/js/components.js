class Components {
    
    static renderNavbar(containerId = 'navbar') {
        
        const user = (typeof Auth !== 'undefined') ? Auth.getUser() : null;
        const isAdmin = (typeof Auth !== 'undefined') ? Auth.isAdmin() : false;

        const navbarHTML = `
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm" style="border-bottom: 3px solid #10b981;">
                <div class="container-fluid">
                    <a class="navbar-brand d-flex align-items-center" href="/DB project/frontend/index.html" style="color: #10b981;">
                        <i class="bi bi-train-front-fill me-2 fs-4"></i>
                        <span class="fw-bold">Railway Reservation</span>
                    </a>
                    
                    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                    
                    <div class="collapse navbar-collapse" id="navbarNav">
                        <ul class="navbar-nav ms-auto">
                            ${user ? `
                                <li class="nav-item">
                                    <a class="nav-link" href="/DB project/frontend/search.html" style="color: #10b981; font-weight: 500;">
                                        <i class="bi bi-search me-1"></i>Search Trains
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="/DB project/frontend/bookings.html" style="color: #10b981; font-weight: 500;">
                                        <i class="bi bi-ticket-perforated me-1"></i>My Bookings
                                    </a>
                                </li>
                                ${isAdmin ? `
                                    <li class="nav-item dropdown">
                                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" style="color: #10b981; font-weight: 500;">
                                            <i class="bi bi-gear-fill me-1"></i>Admin
                                        </a>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li><a class="dropdown-item" href="/DB project/frontend/admin/dashboard.html">Dashboard</a></li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><a class="dropdown-item" href="/DB project/frontend/admin/trains.html">Trains</a></li>
                                            <li><a class="dropdown-item" href="/DB project/frontend/admin/stations.html">Stations</a></li>
                                            <li><a class="dropdown-item" href="/DB project/frontend/admin/routes.html">Routes</a></li>
                                            <li><a class="dropdown-item" href="/DB project/frontend/admin/schedules.html">Schedules</a></li>
                                        </ul>
                                    </li>
                                ` : ''}
                                <li class="nav-item dropdown">
                                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" style="color: #10b981; font-weight: 500;">
                                        <i class="bi bi-person-circle me-1"></i>${user.FirstName || user.Username}
                                    </a>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><a class="dropdown-item" href="/DB project/frontend/dashboard.html">Dashboard</a></li>
                                        <li><a class="dropdown-item" href="/DB project/frontend/profile.html">Profile</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item" href="#" onclick="Auth.logout(); return false;">
                                            <i class="bi bi-box-arrow-right me-1"></i>Logout
                                        </a></li>
                                    </ul>
                                </li>
                            ` : `
                                <li class="nav-item d-flex align-items-center">
                                    <a class="nav-link" href="/DB project/frontend/login.html" style="color: #10b981; font-weight: 500;">
                                        <i class="bi bi-box-arrow-in-right me-1"></i>Login
                                    </a>
                                </li>
                                <li class="nav-item d-flex align-items-center">
                                    <a class="btn btn-success text-white ms-2 px-4 py-2" href="/DB project/frontend/register.html" style="background: #10b981; border: none; border-radius: 8px;">
                                        <i class="bi bi-person-plus me-1"></i>Register
                                    </a>
                                </li>
                            `}
                        </ul>
                    </div>
                </div>
            </nav>
        `;

        const container = document.getElementById(containerId);
        if (container) {
            container.innerHTML = navbarHTML;
        }
    }

    static renderFooter(containerId = 'footer') {
        const footerHTML = `
            <footer class="bg-white mt-5" style="border-top: 3px solid #10b981;">
                <div class="container py-4">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <h6 class="fw-bold mb-3" style="color: #10b981;">
                                <i class="bi bi-train-front-fill me-2"></i>Railway Reservation
                            </h6>
                            <p class="text-muted" style="font-size: 0.9rem;">
                                Your trusted partner for convenient and secure train ticket bookings across Sri Lanka.
                            </p>
                            <div class="d-flex gap-2 mt-3">
                                <a href="#" class="btn btn-sm rounded-circle" style="width: 35px; height: 35px; background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 0; display: flex; align-items: center; justify-content: center;">
                                    <i class="bi bi-facebook"></i>
                                </a>
                                <a href="#" class="btn btn-sm rounded-circle" style="width: 35px; height: 35px; background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 0; display: flex; align-items: center; justify-content: center;">
                                    <i class="bi bi-twitter"></i>
                                </a>
                                <a href="#" class="btn btn-sm rounded-circle" style="width: 35px; height: 35px; background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 0; display: flex; align-items: center; justify-content: center;">
                                    <i class="bi bi-instagram"></i>
                                </a>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <h6 class="fw-bold mb-3" style="color: #10b981;">Quick Links</h6>
                            <ul class="list-unstyled">
                                <li class="mb-2"><a href="/DB project/frontend/search.html" class="text-muted text-decoration-none" style="font-size: 0.9rem;"><i class="bi bi-chevron-right me-1" style="font-size: 0.7rem; color: #10b981;"></i>Search Trains</a></li>
                                <li class="mb-2"><a href="/DB project/frontend/bookings.html" class="text-muted text-decoration-none" style="font-size: 0.9rem;"><i class="bi bi-chevron-right me-1" style="font-size: 0.7rem; color: #10b981;"></i>My Bookings</a></li>
                                <li class="mb-2"><a href="/DB project/frontend/index.html" class="text-muted text-decoration-none" style="font-size: 0.9rem;"><i class="bi bi-chevron-right me-1" style="font-size: 0.7rem; color: #10b981;"></i>About Us</a></li>
                                <li class="mb-2"><a href="#" class="text-muted text-decoration-none" style="font-size: 0.9rem;"><i class="bi bi-chevron-right me-1" style="font-size: 0.7rem; color: #10b981;"></i>FAQs</a></li>
                            </ul>
                        </div>
                        <div class="col-md-3 mb-3">
                            <h6 class="fw-bold mb-3" style="color: #10b981;">Support</h6>
                            <ul class="list-unstyled">
                                <li class="mb-2"><a href="#" class="text-muted text-decoration-none" style="font-size: 0.9rem;"><i class="bi bi-chevron-right me-1" style="font-size: 0.7rem; color: #10b981;"></i>Help Center</a></li>
                                <li class="mb-2"><a href="#" class="text-muted text-decoration-none" style="font-size: 0.9rem;"><i class="bi bi-chevron-right me-1" style="font-size: 0.7rem; color: #10b981;"></i>Contact Us</a></li>
                                <li class="mb-2"><a href="#" class="text-muted text-decoration-none" style="font-size: 0.9rem;"><i class="bi bi-chevron-right me-1" style="font-size: 0.7rem; color: #10b981;"></i>Terms of Service</a></li>
                                <li class="mb-2"><a href="#" class="text-muted text-decoration-none" style="font-size: 0.9rem;"><i class="bi bi-chevron-right me-1" style="font-size: 0.7rem; color: #10b981;"></i>Privacy Policy</a></li>
                            </ul>
                        </div>
                        <div class="col-md-3 mb-3">
                            <h6 class="fw-bold mb-3" style="color: #10b981;">Contact Info</h6>
                            <ul class="list-unstyled">
                                <li class="mb-2 text-muted" style="font-size: 0.9rem;">
                                    <i class="bi bi-geo-alt-fill me-2" style="color: #10b981;"></i>
                                    Colombo, Sri Lanka
                                </li>
                                <li class="mb-2">
                                    <a href="mailto:info@railway.lk" class="text-muted text-decoration-none" style="font-size: 0.9rem;">
                                        <i class="bi bi-envelope-fill me-2" style="color: #10b981;"></i>
                                        info@railway.lk
                                    </a>
                                </li>
                                <li class="mb-2">
                                    <a href="tel:+94112345678" class="text-muted text-decoration-none" style="font-size: 0.9rem;">
                                        <i class="bi bi-telephone-fill me-2" style="color: #10b981;"></i>
                                        +94 11 234 5678
                                    </a>
                                </li>
                                <li class="mb-2 text-muted" style="font-size: 0.9rem;">
                                    <i class="bi bi-clock-fill me-2" style="color: #10b981;"></i>
                                    24/7 Customer Support
                                </li>
                            </ul>
                        </div>
                    </div>
                    <hr class="my-3" style="border-color: rgba(16, 185, 129, 0.2);">
                    <div class="row align-items-center">
                        <div class="col-md-6 text-center text-md-start mb-2 mb-md-0">
                            <small class="text-muted" style="font-size: 0.85rem;">
                                &copy; 2026 Railway Reservation System. All rights reserved.
                            </small>
                        </div>
                        <div class="col-md-6 text-center text-md-end">
                            <small class="text-muted" style="font-size: 0.85rem;">
                                CSC1042 Database Management Systems Project
                            </small>
                        </div>
                    </div>
                </div>
            </footer>
        `;

        const container = document.getElementById(containerId);
        if (container) {
            container.innerHTML = footerHTML;
        }
    }

    static loadingSpinner(text = 'Loading...') {
        return `
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">${text}</span>
                </div>
                <p class="mt-3 text-muted">${text}</p>
            </div>
        `;
    }

    static emptyState(icon, title, message) {
        return `
            <div class="text-center py-5">
                <i class="bi ${icon} display-1 text-muted"></i>
                <h4 class="mt-3">${title}</h4>
                <p class="text-muted">${message}</p>
            </div>
        `;
    }

    static dataTable(columns, data, options = {}) {
        const { hoverable = true, striped = true, responsive = true } = options;

        const tableClasses = [
            'table',
            hoverable ? 'table-hover' : '',
            striped ? 'table-striped' : ''
        ].filter(Boolean).join(' ');

        const tableHTML = `
            ${responsive ? '<div class="table-responsive">' : ''}
            <table class="${tableClasses}">
                <thead class="table-light">
                    <tr>
                        ${columns.map(col => `<th>${col.label}</th>`).join('')}
                    </tr>
                </thead>
                <tbody>
                    ${data.length > 0 ? data.map(row => `
                        <tr>
                            ${columns.map(col => {
            const value = row[col.field];
            const formatted = col.formatter ? col.formatter(value, row) : value;
            return `<td>${formatted || '-'}</td>`;
        }).join('')}
                        </tr>
                    `).join('') : `
                        <tr>
                            <td colspan="${columns.length}" class="text-center text-muted">No data available</td>
                        </tr>
                    `}
                </tbody>
            </table>
            ${responsive ? '</div>' : ''}
        `;

        return tableHTML;
    }

    static badge(text, variant = 'primary') {
        return `<span class="badge bg-${variant}">${text}</span>`;
    }

    static card({ title, body, footer, variant = '' }) {
        return `
            <div class="card ${variant ? 'border-' + variant : ''}">
                ${title ? `
                    <div class="card-header ${variant ? 'bg-' + variant + ' text-white' : ''}">
                        ${title}
                    </div>
                ` : ''}
                ${body ? `<div class="card-body">${body}</div>` : ''}
                ${footer ? `<div class="card-footer text-muted">${footer}</div>` : ''}
            </div>
        `;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    Components.renderNavbar();
    Components.renderFooter();
});
