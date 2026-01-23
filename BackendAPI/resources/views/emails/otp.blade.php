<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Verify Your Identity</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #f8fafc;
            margin: 0;
            padding: 0;
            width: 100% !important;
        }

        .email-container {
            max-width: 480px;
            margin: 20px auto;
            background-color: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
        }

        /* Header - Compact */
        .header {
            background: linear-gradient(135deg, #4f46e5 0%, #06b6d4 100%);
            padding: 24px 20px;
            text-align: center;
        }

        .logo-box {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.2);
            width: 48px;
            height: 48px;
            border-radius: 12px;
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            margin-bottom: 12px;
        }

        .logo-text {
            color: #ffffff;
            font-size: 20px;
            font-weight: 800;
        }

        .header h1 {
            color: #ffffff;
            margin: 0;
            font-size: 20px;
            font-weight: 800;
        }

        /* Content - Streamlined */
        .content {
            padding: 24px 24px;
            color: #1e293b;
            text-align: center;
        }

        .content h2 {
            margin: 0 0 8px 0;
            font-size: 22px;
            font-weight: 800;
            color: #0f172a;
        }

        .content p {
            margin: 0 0 20px 0;
            font-size: 15px;
            line-height: 1.5;
            color: #64748b;
        }

        /* OTP Mechanism - Condensed */
        .otp-container {
            background-color: #f8fafc;
            border: 2px dashed #cbd5e1;
            border-radius: 12px;
            padding: 20px 10px;
            margin: 20px 0;
            cursor: pointer;
            transition: all 0.2s;
        }

        .otp-container:hover {
            border-color: #6366f1;
            background-color: #f1f5f9;
        }

        .otp-label {
            display: block;
            font-size: 10px;
            font-weight: 700;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-bottom: 8px;
        }

        .otp-code {
            display: block;
            margin: 0;
            font-family: 'Monaco', 'Consolas', monospace;
            font-size: 32px;
            font-weight: 800;
            color: #4f46e5;
            letter-spacing: 6px;
            -webkit-user-select: all;
            user-select: all;
        }

        .copy-info {
            margin-top: 12px;
            font-size: 11px;
            font-weight: 700;
            color: #6366f1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
        }

        .security-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-top: 16px;
        }

        .security-timer {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            color: #d97706;
            font-size: 12px;
            font-weight: 600;
        }

        /* Footer - Minimal */
        .footer {
            padding: 20px 24px;
            background-color: #f8fafc;
            border-top: 1px solid #e2e8f0;
            text-align: center;
        }

        .footer-links {
            margin-bottom: 12px;
        }

        .footer-links a {
            color: #94a3b8;
            text-decoration: none;
            margin: 0 8px;
            font-size: 11px;
            font-weight: 600;
        }

        .footer-text {
            color: #cbd5e1;
            font-size: 10px;
            margin: 0;
        }

        @media screen and (max-width: 480px) {
            .email-container {
                margin: 0;
                border-radius: 0;
                border: none;
            }
        }
    </style>
</head>

<body>
    <div class="email-wrapper" style="padding: 10px 0;">
        <center>
            <div class="email-container">
                <div class="header">
                    <div class="logo-box">
                        <div class="logo-text">KF</div>
                    </div>
                    <h1>KinFolk</h1>
                </div>

                <div class="content">
                    <h2>Verify Your Email</h2>
                    <p>Hi <strong>{{ $name ?? 'User' }}</strong>, use the code below to complete your verification.</p>

                    <!-- OTP Block -->
                    <div class="otp-container" id="otpBox" onclick="copyOTP()" style="position: relative;">
                        <span class="otp-label">Security Code</span>
                        <div class="otp-code" id="otpCode" style="cursor: pointer;">{{ $otp ?? 'XXXXXX' }}</div>
                        <div class="copy-info" id="copyHint">
                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                            <span id="copyText">TAP TO COPY</span>
                        </div>
                        
                        <!-- Floating Toast (Hidden by default) -->
                        <div id="copyToast" style="display: none; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: #10b981; color: white; padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3); z-index: 10;">
                            ✓ COPIED!
                        </div>
                    </div>
                </div>

                <div class="footer">
                    <div class="footer-links">
                        <a href="#">Support</a>
                        <a href="#">Privacy</a>
                        <a href="#">Security</a>
                    </div>
                    <p class="footer-text">&copy; {{ date('Y') }} KinFolk. Sent for your security.</p>
                </div>
            </div>
        </center>
    </div>

    <script>
        function copyOTP() {
            const otpCode = document.getElementById('otpCode').innerText;
            const toast = document.getElementById('copyToast');
            const box = document.getElementById('otpBox');
            
            // Create temporary textarea for reliable copying
            const el = document.createElement('textarea');
            el.value = otpCode;
            el.setAttribute('readonly', '');
            el.style.position = 'absolute';
            el.style.left = '-9999px';
            document.body.appendChild(el);
            
            const selected = document.getSelection().rangeCount > 0 ? document.getSelection().getRangeAt(0) : false;
            el.select();
            
            try {
                const successful = document.execCommand('copy');
                if (successful) {
                    // Visual Feedback
                    box.style.borderColor = '#10b981';
                    box.style.backgroundColor = '#ecfdf5';
                    toast.style.display = 'block';
                    
                    setTimeout(() => {
                        box.style.borderColor = '#cbd5e1';
                        box.style.backgroundColor = '#f8fafc';
                        toast.style.display = 'none';
                    }, 2000);
                }
            } catch (err) {
                console.error('Copy failed', err);
            }
            
            document.body.removeChild(el);
            if (selected) {
                document.getSelection().removeAllRanges();
                document.getSelection().addRange(selected);
            }
        }
    </script>
</body>

</html>