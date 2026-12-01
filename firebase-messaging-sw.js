importScripts('https://www.gstatic.com/firebasejs/9.0.0/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/9.0.0/firebase-messaging-compat.js');

// TODO: Ganti dengan Firebase Config Anda dari Console -> Project Settings -> General -> Web App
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

messaging.onBackgroundMessage((payload) => {
    console.log('[firebase-messaging-sw.js] Received background message ', payload);
    const notificationTitle = payload.notification.title;
    const notificationOptions = {
        body: payload.notification.body,
        icon: '/kasirkita/assets/img/logo.png',
        data: payload.data
    };

    self.registration.showNotification(notificationTitle, notificationOptions);
});