<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('The website is under maintenance.') }}</title>
    <meta name="robots" content="noindex, nofollow">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: linear-gradient(135deg, #F5F6F8, #eef2ff);
            color: #1f2937;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .maintenance-wrapper {
            width: 100%;
            max-width: 680px;
        }

        .maintenance-card {
            background: #ffffff;
            border-radius: 20px;
            padding: 48px 34px;
            text-align: center;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.08);
            border: 1px solid #e5e7eb;
        }

        .icon {
            width: 84px;
            height: 84px;
            margin: 0 auto 24px;
            border-radius: 50%;
            background: #eef2ff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
        }

        h1 {
            font-size: 32px;
            line-height: 1.3;
            margin-bottom: 16px;
            color: #111827;
        }

        p {
            font-size: 16px;
            line-height: 1.8;
            color: #4b5563;
            margin-bottom: 12px;
        }

        .note {
            margin-top: 24px;
            padding: 14px 10px;
            background: #f9fafb;
            border: 1px dashed #d1d5db;
            border-radius: 12px;
            font-size: 14px;
            color: #6b7280;
        }

        .footer {
            margin-top: 20px;
            font-size: 14px;
            color: #9ca3af;
        }

        @media (max-width: 640px) {
            .maintenance-card {
                padding: 36px 24px;
            }

            h1 {
                font-size: 26px;
            }

            p {
                font-size: 15px;
            }
        }
    </style>
</head>

<body>
    <div class="maintenance-wrapper">
        <div class="maintenance-card">
            <div class="icon">🛠️</div>

            <h1>{{ __('The website is under maintenance.') }}</h1>

            <p>
                {{ __('We are currently upgrading our system to provide you with a better experience.') }}
            </p>

            <p>
                {{ __('Please come back in a few minutes. Thank you for your patience.') }}
            </p>

            <div class="note">
                {{ __('If you need urgent assistance, please contact the administrator or customer service department.') }}
            </div>

            <div class="footer">
                © {{ date('Y') }} {{ config('app.name') }}
            </div>
        </div>
    </div>
</body>

</html>