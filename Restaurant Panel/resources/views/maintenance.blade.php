<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      <?php if(str_replace('_', '-', app()->getLocale()) == 'ar' || @$_COOKIE['is_rtl'] == 'true'){ ?> dir="rtl" <?php } ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Maintenance Mode - {{ config('app.name', 'DC Delivery') }}</title>

    <!-- Firebase SDK (make sure these are loaded) -->
    <script src="https://www.gstatic.com/firebasejs/8.10.1/firebase-app.js"></script>
    <script src="https://www.gstatic.com/firebasejs/8.10.1/firebase-firestore.js"></script>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

    <style>
        :root{
            --bg1:#0B1220;
            --bg2:#0F1B33;
            --card: rgba(255,255,255,.08);
            --border: rgba(255,255,255,.14);
            --text: rgba(255,255,255,.92);
            --muted: rgba(255,255,255,.68);
            --accent: #7C3AED;
            --accent2:#22C55E;
            --warning:#F59E0B;
            --danger:#EF4444;
        }

        *{ box-sizing:border-box; }
        body{
            margin:0;
            font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
            color: var(--text);
            min-height:100vh;
            background:
                radial-gradient(1000px 600px at 20% 10%, rgba(124,58,237,.35), transparent 60%),
                radial-gradient(900px 500px at 80% 20%, rgba(34,197,94,.25), transparent 55%),
                linear-gradient(135deg, var(--bg1), var(--bg2));
            display:flex;
            align-items:center;
            justify-content:center;
            padding: 28px;
        }

        .wrap{
            width:100%;
            max-width: 980px;
            display:grid;
            grid-template-columns: 1.1fr .9fr;
            gap: 18px;
        }

        @media (max-width: 860px){
            .wrap{ grid-template-columns: 1fr; }
        }

        .card{
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 18px;
            box-shadow: 0 12px 40px rgba(0,0,0,.35);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .left{
            padding: 30px 28px;
            position:relative;
            overflow:hidden;
        }

        .badge{
            display:inline-flex;
            align-items:center;
            gap:10px;
            padding: 8px 12px;
            border-radius: 999px;
            border:1px solid rgba(255,255,255,.18);
            background: rgba(0,0,0,.18);
            font-size: 13px;
            color: var(--muted);
        }

        .dot{
            width:10px; height:10px; border-radius:999px;
            background: var(--accent);
            box-shadow: 0 0 0 6px rgba(124,58,237,.18);
        }

        h1{
            margin: 14px 0 10px;
            font-size: 42px;
            line-height: 1.05;
            letter-spacing: -0.02em;
        }

        p{
            margin: 0;
            color: var(--muted);
            font-size: 16px;
            line-height: 1.6;
        }

        .msg{
            margin-top: 14px;
            padding: 14px 14px;
            border-radius: 14px;
            border: 1px solid rgba(255,255,255,.12);
            background: rgba(0,0,0,.18);
            color: rgba(255,255,255,.86);
            font-size: 15px;
            transition: all 0.3s ease;
        }

        .msg.warning{
            border-color: var(--warning);
            background: rgba(245,158,11,0.1);
        }

        .actions{
            display:flex;
            flex-wrap:wrap;
            gap:10px;
            margin-top: 18px;
        }

        .btn{
            appearance:none;
            border: 1px solid rgba(255,255,255,.16);
            background: rgba(255,255,255,.06);
            color: var(--text);
            padding: 10px 14px;
            border-radius: 12px;
            cursor:pointer;
            font-weight: 600;
            font-size: 14px;
            transition: transform .06s ease, background .15s ease, border-color .15s ease;
        }
        .btn:hover{
            background: rgba(255,255,255,.10);
            border-color: rgba(255,255,255,.22);
        }
        .btn:active{ transform: translateY(1px); }

        .btn.primary{
            background: linear-gradient(135deg, rgba(124,58,237,.95), rgba(124,58,237,.55));
            border-color: rgba(124,58,237,.45);
        }

        .btn.secondary{
            background: linear-gradient(135deg, rgba(34,197,94,.95), rgba(34,197,94,.55));
            border-color: rgba(34,197,94,.45);
        }

        .right{
            padding: 26px 22px;
            display:flex;
            flex-direction:column;
            gap: 14px;
        }

        .panelTitle{
            font-weight: 700;
            font-size: 14px;
            color: rgba(255,255,255,.82);
            letter-spacing: .02em;
        }

        .statusRow{
            display:flex;
            align-items:center;
            justify-content:space-between;
            padding: 12px 14px;
            border-radius: 14px;
            border: 1px solid rgba(255,255,255,.12);
            background: rgba(0,0,0,.16);
        }

        .statusLeft{
            display:flex;
            align-items:center;
            gap: 10px;
        }

        .pulse{
            width: 10px; height: 10px; border-radius:999px;
            background: var(--accent2);
            box-shadow: 0 0 0 0 rgba(34,197,94,.55);
            animation: pulse 1.4s infinite;
        }
        
        .pulse.warning{
            background: var(--warning);
            box-shadow: 0 0 0 0 rgba(245,158,11,.55);
        }
        
        .pulse.danger{
            background: var(--danger);
            box-shadow: 0 0 0 0 rgba(239,68,68,.55);
        }
        
        @keyframes pulse{
            0%{ box-shadow: 0 0 0 0 rgba(34,197,94,.55); }
            70%{ box-shadow: 0 0 0 10px rgba(34,197,94,0); }
            100%{ box-shadow: 0 0 0 0 rgba(34,197,94,0); }
        }

        .small{
            font-size: 13px;
            color: var(--muted);
        }

        .kv{
            display:grid;
            grid-template-columns: 140px 1fr;
            gap: 10px;
            padding: 12px 14px;
            border-radius: 14px;
            border: 1px solid rgba(255,255,255,.12);
            background: rgba(0,0,0,.16);
        }

        .k{
            color: rgba(255,255,255,.78);
            font-weight: 600;
            font-size: 13px;
        }
        .v{
            color: rgba(255,255,255,.66);
            font-size: 13px;
            word-break: break-word;
        }

        .footer{
            margin-top:auto;
            display:flex;
            justify-content:space-between;
            gap:10px;
            flex-wrap:wrap;
            color: rgba(255,255,255,.55);
            font-size: 12px;
        }

        .spinner{
            width: 16px; height: 16px;
            border: 2px solid rgba(255,255,255,.22);
            border-top-color: rgba(255,255,255,.9);
            border-radius: 50%;
            animation: spin .8s linear infinite;
            display:none;
        }
        
        .spinner.visible{
            display:inline-block;
        }
        
        @keyframes spin { to { transform: rotate(360deg); } }

        .loading{
            opacity: 0.6;
            pointer-events: none;
        }

        .error-badge{
            color: var(--danger);
            font-size: 12px;
            margin-top: 8px;
        }
    </style>
</head>

<body>
    <div class="wrap">
        <section class="card left">
            <div class="badge">
                <span class="dot"></span>
                <span id="maintenanceLabel">Maintenance Mode</span>
            </div>

            <h1 id="titleText">We'll be back soon.</h1>
            <p id="subText">We're doing some updates to improve performance and reliability.</p>

            <div class="msg" id="messageBox">
                <span id="messageText">Loading maintenance message...</span>
            </div>

            <div class="actions">
                <button class="btn primary" id="retryBtn">
                    <span class="spinner" id="spin"></span>
                    <span>Check Status</span>
                </button>
                <button class="btn" id="homeBtn">Go Home</button>
                <button class="btn secondary" id="contactBtn">Contact Support</button>
            </div>
        </section>

        <aside class="card right">
            <div class="panelTitle">System Status</div>

            <div class="statusRow">
                <div class="statusLeft">
                    <span class="pulse" id="statusPulse"></span>
                    <div>
                        <div style="font-weight:700;" id="statusTitle">Checking status...</div>
                        <div class="small" id="statusSub">Please wait</div>
                    </div>
                </div>
                <div class="small" id="timeNow">--:--</div>
            </div>

            <div class="panelTitle">Maintenance Details</div>

            <div class="kv">
                <div class="k">Environment</div>
                <div class="v" id="envText">Restaurant Panel</div>
            </div>

            <div class="kv">
                <div class="k">Firebase Project</div>
                <div class="v" id="projectText">Loading...</div>
            </div>

            <div class="kv">
                <div class="k">Mode Status</div>
                <div class="v" id="modeStatus">Checking...</div>
            </div>

            <div class="kv">
                <div class="k">Last Updated</div>
                <div class="v" id="lastUpdated">--</div>
            </div>

            <div class="footer">
                <span>© <span id="year"></span> DC Delivery</span>
                <span id="hint">Contact support if issues persist</span>
            </div>
        </aside>
    </div>

    <script>
        // Initialize Firebase configuration (from your existing setup)
        const firebaseConfig = {
            apiKey: "{{ config('services.firebase.api_key') }}",
            authDomain: "{{ config('services.firebase.auth_domain') }}",
            projectId: "{{ config('services.firebase.project_id') }}",
            storageBucket: "{{ config('services.firebase.storage_bucket') }}",
            messagingSenderId: "{{ config('services.firebase.messaging_sender_id') }}",
            appId: "{{ config('services.firebase.app_id') }}",
            measurementId: "{{ config('services.firebase.measurement_id') }}"
        };

        // Initialize Firebase
        let app, db;
        try {
            app = firebase.initializeApp(firebaseConfig);
            db = firebase.firestore(app);
            console.log('Firebase initialized successfully');
        } catch (e) {
            console.error('Firebase init error:', e);
        }

        // UI Helpers
        document.getElementById('year').textContent = new Date().getFullYear();
        document.getElementById('pageText').textContent = window.location.host + window.location.pathname;
        document.getElementById('projectText').textContent = firebaseConfig.projectId || 'dcfood-98f6a';

        // Live clock
        setInterval(function(){
            var d = new Date();
            document.getElementById('timeNow').textContent =
                d.toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});
        }, 1000);

        // Button handlers
        document.getElementById('homeBtn').addEventListener('click', function(){
            window.location.href = '/';
        });

        document.getElementById('contactBtn').addEventListener('click', function(){
            window.location.href = '/contact-us';
        });

        document.getElementById('retryBtn').addEventListener('click', function(){
            var spin = document.getElementById('spin');
            spin.classList.add('visible');
            document.body.classList.add('loading');
            
            setTimeout(function(){ 
                window.location.reload(); 
            }, 800);
        });

        // Main function to fetch maintenance data from Firestore
        async function fetchMaintenanceData() {
            try {
                if (!db) {
                    throw new Error('Firestore not initialized');
                }

                // Try different possible paths for maintenance settings
                const paths = [
                    { collection: 'settings', doc: 'appConfig' },
                    { collection: 'settings', doc: 'maintenance' },
                    { collection: 'config', doc: 'app' }
                ];

                let maintenanceData = null;
                let usedPath = null;

                for (const path of paths) {
                    try {
                        const docRef = db.collection(path.collection).doc(path.doc);
                        const docSnap = await docRef.get();
                        
                        if (docSnap.exists) {
                            maintenanceData = docSnap.data();
                            usedPath = path;
                            console.log('Found maintenance data at:', path);
                            break;
                        }
                    } catch (e) {
                        console.log(`Path ${path.collection}/${path.doc} not accessible:`, e.message);
                    }
                }

                if (!maintenanceData) {
                    throw new Error('No maintenance configuration found in Firestore');
                }

                // Extract maintenance settings
                const maintenanceMode = maintenanceData.maintenance_mode === true || 
                                       maintenanceData.maintenance === true ||
                                       maintenanceData.maintenanceMode === true;

                const maintenanceMessage = maintenanceData.maintenance_message || 
                                          maintenanceData.message || 
                                          maintenanceData.msg ||
                                          'System maintenance in progress. Please try again later.';

                const customerWeb = maintenanceData.Customer_web === true;
                const restaurantWeb = maintenanceData.Restaurant_web === true;
                const customerApp = maintenanceData.customerApp === true;
                const restaurantApp = maintenanceData.restaurantApp === true;
                const driverApp = maintenanceData.driverApp === false;

                // Update UI with maintenance message
                document.getElementById('messageText').textContent = maintenanceMessage;

                // Update status based on mode
                const statusPulse = document.getElementById('statusPulse');
                const statusTitle = document.getElementById('statusTitle');
                const statusSub = document.getElementById('statusSub');
                const modeStatus = document.getElementById('modeStatus');
                const lastUpdated = document.getElementById('lastUpdated');

                if (maintenanceMode) {
                    statusPulse.className = 'pulse warning';
                    statusTitle.textContent = 'Maintenance Active';
                    statusSub.textContent = 'System temporarily unavailable';
                    modeStatus.textContent = '🔴 Active';
                    
                    // Show which platforms are affected
                    let affected = [];
                    if (customerWeb) affected.push('Customer Website');
                    if (restaurantWeb) affected.push('Restaurant Panel');
                    if (customerApp) affected.push('Customer App');
                    if (restaurantApp) affected.push('Restaurant App');
                    
                    if (affected.length > 0) {
                        statusSub.textContent = `Affected: ${affected.join(', ')}`;
                    }
                } else {
                    statusPulse.className = 'pulse';
                    statusTitle.textContent = 'System Online';
                    statusSub.textContent = 'All systems operational';
                    modeStatus.textContent = '🟢 Inactive';
                    
                    // If maintenance is off but we're on maintenance page, show warning
                    document.getElementById('messageBox').classList.add('warning');
                    document.getElementById('messageText').textContent = 
                        'Maintenance mode is currently disabled. You may have reached this page in error.';
                }

                // Update last modified if available
                if (docSnap && docSnap._document) {
                    const updateTime = docSnap._document.updateTime;
                    if (updateTime) {
                        const date = new Date(updateTime.seconds * 1000);
                        lastUpdated.textContent = date.toLocaleString();
                    } else {
                        lastUpdated.textContent = 'Unknown';
                    }
                }

                // Log for debugging
                console.log('Maintenance Data Loaded:', {
                    mode: maintenanceMode,
                    message: maintenanceMessage,
                    path: usedPath,
                    platforms: { customerWeb, restaurantWeb, customerApp, restaurantApp, driverApp }
                });

            } catch (error) {
                console.error('Error fetching maintenance data:', error);
                
                // Show error in UI
                document.getElementById('messageText').textContent = 
                    'Unable to load maintenance status. Using default message.';
                document.getElementById('messageBox').classList.add('warning');
                
                // Add error details
                const errorDiv = document.createElement('div');
                errorDiv.className = 'error-badge';
                errorDiv.textContent = 'Firebase connection issue. Please try again.';
                document.getElementById('messageBox').appendChild(errorDiv);
                
                // Set default values
                document.getElementById('statusTitle').textContent = 'Status Unknown';
                document.getElementById('statusSub').textContent = 'Unable to connect to Firebase';
                document.getElementById('modeStatus').textContent = '⚪ Unknown';
            } finally {
                document.body.classList.remove('loading');
            }
        }

        // Execute when page loads
        document.addEventListener('DOMContentLoaded', function() {
            fetchMaintenanceData();
            
            // Auto-refresh every 30 seconds to check if maintenance ended
            setInterval(fetchMaintenanceData, 30000);
        });
    </script>
</body>
</html>