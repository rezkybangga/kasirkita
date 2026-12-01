        </main>
    </div>
    
    <?php
    // Fetch Ringtone Config for Frontend JS
    $ringtone_cfg = $pdo->query("SELECT ringtone_enabled, ringtone_source FROM settings WHERE id = 1")->fetch();
    $ringtone_enabled = $ringtone_cfg['ringtone_enabled'] ?? 0;
    $ringtone_source = $ringtone_cfg['ringtone_source'] ?? 'https://actions.google.com/sounds/v1/alarms/dinner_bell_triangle.ogg';
    ?>
    <script>
        window.RINGTONE_CONFIG = {
            enabled: <?php echo $ringtone_enabled ? 'true' : 'false'; ?>,
            source: '<?php echo $ringtone_source; ?>'
        };

        function notificationManager() {
            return {
                open: false,
                list: [],
                unreadCount: 0,
                lastId: 0,
                
                initNotif() {
                    this.fetchNotifications(true);
                    setInterval(() => {
                        this.fetchNotifications(false);
                    }, 5000); // Polling every 5 seconds
                },
                
                fetchNotifications(isInitial) {
                    fetch('../api/get_notifications.php?last_id=' + this.lastId)
                    .then(res => res.json())
                    .then(data => {
                        this.unreadCount = data.unread;
                        if (isInitial) {
                            this.list = data.recent || [];
                            if(this.list.length > 0) this.lastId = this.list[0].id;
                        } else {
                            if (data.new && data.new.length > 0) {
                                this.list = [...data.new, ...this.list].slice(0, 50); // Keep max 50
                                this.lastId = data.new[0].id;
                                this.playRingtone();
                            }
                        }
                    }).catch(err => console.log('Poll error', err));
                },
                
                playRingtone() {
                    if (window.RINGTONE_CONFIG && window.RINGTONE_CONFIG.enabled) {
                        const audio = new Audio(window.RINGTONE_CONFIG.source);
                        audio.play().catch(e => console.log('Autoplay prevented', e));
                    }
                },
                
                toggleDropdown() {
                    this.open = !this.open;
                    if (this.open && this.unreadCount > 0) {
                        this.markAllRead();
                    }
                },
                
                markAllRead() {
                    fetch('../api/mark_notifications_read.php').then(() => {
                        this.unreadCount = 0;
                        this.list.forEach(n => n.is_read = 1);
                    });
                }
            }
        }
    </script>
    <script src="../assets/js/fcm.js"></script>
</body>
</html>
