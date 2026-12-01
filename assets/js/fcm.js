// fcm.js - Masukkan file ini ke halaman yang butuh menerima notifikasi (contoh: admin dashboard atau beranda pos)
// Pastikan script firebase di-load sebelumnya di HTML, atau kita load secara dinamis:

const loadFirebase = async () => {
    // TODO: Ganti dengan Firebase Config Anda dari Console
    const firebaseConfig = {
        apiKey: "GANTI_DENGAN_API_KEY",
        authDomain: "GANTI_DENGAN_AUTH_DOMAIN",
        projectId: "GANTI_DENGAN_PROJECT_ID",
        storageBucket: "GANTI_DENGAN_STORAGE_BUCKET",
        messagingSenderId: "GANTI_DENGAN_MESSAGING_SENDER_ID",
        appId: "GANTI_DENGAN_APP_ID"
    };

    firebase.initializeApp(firebaseConfig);
    const messaging = firebase.messaging();

    try {
        const permission = await Notification.requestPermission();
        if (permission === 'granted') {
            console.log('Notification permission granted.');
            // Dapatkan token
            // TODO: Ganti VAPID_KEY dengan key dari tab Cloud Messaging di Firebase Console
            const token = await messaging.getToken({ vapidKey: 'GANTI_DENGAN_VAPID_KEY' });
            if (token) {
                console.log('FCM Token:', token);
                // Simpan token ke database via API kita
                await fetch('/kasirkita/api/save_fcm_token.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ token: token })
                });
            }
        }
    } catch (error) {
        console.error('Error getting FCM token:', error);
    }

    messaging.onMessage((payload) => {
        console.log('Message received. ', payload);
        
        // Tampilkan notifikasi saat aplikasi sedang dibuka
        new Notification(payload.notification.title, {
            body: payload.notification.body,
            icon: '/kasirkita/assets/img/logo.png'
        });
        
        // Auto-refresh halaman jika sedang berada di riwayat transaksi
        if (window.location.pathname.includes('history.php') || window.location.pathname.includes('index.php')) {
            // Optional: You could reload silently via fetch, but simple reload is safe
            // setTimeout(() => window.location.reload(), 2000);
        }
    });
};

// Cek apakah browser mendukung service worker
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/kasirkita/firebase-messaging-sw.js')
    .then((registration) => {
        console.log('Registration successful, scope is:', registration.scope);
        // Load firebase scripts dynamically if not present
        if(typeof firebase === 'undefined') {
            const script1 = document.createElement('script');
            script1.src = 'https://www.gstatic.com/firebasejs/9.0.0/firebase-app-compat.js';
            document.head.appendChild(script1);
            
            const script2 = document.createElement('script');
            script2.src = 'https://www.gstatic.com/firebasejs/9.0.0/firebase-messaging-compat.js';
            script2.onload = loadFirebase;
            document.head.appendChild(script2);
        } else {
            loadFirebase();
        }
    }).catch((err) => {
        console.log('Service worker registration failed, error:', err);
    });
}
