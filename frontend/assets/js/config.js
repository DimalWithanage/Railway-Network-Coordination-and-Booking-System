const API_BASE_URL = '/DB project/backend';

const API_ENDPOINTS = {
    
    login: '/squad_c/authentication.php?action=login',
    register: '/squad_c/authentication.php?action=register',
    logout: '/squad_c/authentication.php?action=logout',
    checkSession: '/squad_c/authentication.php?action=check_session',
    updateProfile: '/squad_c/authentication.php?action=update_profile',
    getProfile: '/squad_c/authentication.php?action=get_profile',

    trains: {
        list: '/squad_a/train_management.php?action=list',
        get: '/squad_a/train_management.php?action=get',
        search: '/squad_a/train_management.php?action=search',
        create: '/squad_a/train_management.php?action=create',
        update: '/squad_a/train_management.php?action=update',
        delete: '/squad_a/train_management.php?action=delete'
    },

    stations: {
        list: '/squad_a/station_management.php?action=list',
        active: '/squad_a/station_management.php?action=active',
        get: '/squad_a/station_management.php?action=get',
        search: '/squad_a/station_management.php?action=search',
        create: '/squad_a/station_management.php?action=create',
        update: '/squad_a/station_management.php?action=update',
        delete: '/squad_a/station_management.php?action=delete'
    },

    routes: {
        list: '/squad_a/route_management.php?action=list',
        get: '/squad_a/route_management.php?action=get',
        stations: '/squad_a/route_management.php?action=stations',
        create: '/squad_a/route_management.php?action=create',
        update: '/squad_a/route_management.php?action=update',
        delete: '/squad_a/route_management.php?action=delete',
        addStation: '/squad_a/route_management.php?action=add_station'
    },

    schedules: {
        list: '/squad_a/schedule_management.php?action=list',
        active: '/squad_a/schedule_management.php?action=active',
        get: '/squad_a/schedule_management.php?action=get',
        byTrain: '/squad_a/schedule_management.php?action=by_train',
        create: '/squad_a/schedule_management.php?action=create',
        update: '/squad_a/schedule_management.php?action=update',
        delete: '/squad_a/schedule_management.php?action=delete'
    },

    booking: {
        search: '/squad_b/search_trains.php?action=search',
        create: '/squad_b/booking_transaction.php?action=create',
        list: '/squad_b/booking_transaction.php?action=list',
        get: '/squad_b/booking_transaction.php?action=get',
        cancel: '/squad_b/booking_transaction.php?action=cancel'
    },

    reports: {
        revenue: '/squad_c/reports.php?action=revenue',
        occupancy: '/squad_c/reports.php?action=occupancy',
        popular_routes: '/squad_c/reports.php?action=popular_routes'
    }
};

const APP_CONFIG = {
    appName: 'Railway Reservation System',
    version: '1.0.0',
    itemsPerPage: 10,
    sessionTimeout: 3600000, 
    dateFormat: 'YYYY-MM-DD',
    timeFormat: 'HH:mm'
};

const SEAT_CLASSES = {
    FIRST: 'First',
    SECOND: 'Second',
    THIRD: 'Third'
};

const BOOKING_STATUS = {
    PENDING: 'Pending',
    CONFIRMED: 'Confirmed',
    CANCELLED: 'Cancelled',
    COMPLETED: 'Completed'
};

const TRAIN_TYPES = {
    EXPRESS: 'Express',
    INTERCITY: 'Intercity',
    LOCAL: 'Local',
    COMMUTER: 'Commuter'
};
