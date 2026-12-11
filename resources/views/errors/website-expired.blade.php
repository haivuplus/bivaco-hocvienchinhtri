<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    {{-- Favicon --}}
    <link rel="shortcut icon" href="{{ media_asset(get_setting('admin_favicon')) }}">
    <title>Website hết hạn</title>
    <style>
        html,
        body {
            margin: 0;
            padding: 0;
        }

        *,
        :after,
        :before {
            box-sizing: border-box;
        }

        body {
            font-weight: 450;
            letter-spacing: -0.2px;
            text-rendering: optimizelegibility;
            font-family: Inter, -apple-system, BlinkMacSystemFont, "San Francisco", "Segoe UI", Roboto, "Helvetica Neue", sans-serif;
        }

        .btn {
            padding: 0.586vw 0.695vw 0.586vw 0.695vw;
            display: flex;
            align-items: center;
            gap: 0.586vw;
            font-size: 1.025vw;
            font-style: normal;
            font-weight: 450;
            line-height: 1.464vw;
            letter-spacing: 0.07px;
            border-radius: 0.439vw;
            background: #004bad;
            border: 1px solid #004bad;
            text-decoration: none;
            color: #fff;
            /* min-width: calc(50% - 0.439vw); */
        }

        .btn strong {
            font-weight: 600;
        }

        .btn svg {
            width: 1.757vw;
            height: 1.757vw;
            flex-shrink: 0;
        }

        .btn:hover {
            background: #33a0ff;
            border-color: #33a0ff;
        }

        .btn:active {
            background: #007ce8;
            border-color: #007ce8;
        }

        .btn.btn-outline {
            background: #fff;
            color: #004bad;
        }

        .btn.btn-outline:hover {
            background: #f2f9ff;
        }

        .btn.btn-outline:active {
            background: #e6f4ff;
        }

        .btn.full {
            width: 27.818vw;
            min-width: 380px;
            justify-content: center;
        }

        .container {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 1.464vw 0;
            overflow: hidden;
            background: linear-gradient(96.44deg, #c5d5ff, #e2f0ff 51.56%, #d7d4ff);
        }

        .container .bg-left {
            position: absolute;
            top: 17.12vh;
            left: 2.928vw;
        }

        .container .bg-left svg {
            width: 8.126vw;
            height: 2.928vw;
        }

        .content-wrapper {
            display: flex;
            gap: 1.464vw;
            align-items: center;
            max-width: 77.306vw;
        }

        .content-wrapper .block-content {
            width: 36.603vw;
            flex-shrink: 0;
            text-align: center;
        }

        .content-wrapper .block-img img {
            width: 50.512vw;
            height: 27.086vw;
        }

        .content-wrapper h1 {
            font-size: 32px;
            font-weight: 700;
            line-height: 2.635vw;
            color: #004bad;
            margin: 0 0 13px;
            text-transform: uppercase;
        }

        .content-wrapper p {
            font-size: 1.171vw;
            font-style: normal;
            font-weight: 450;
            line-height: 1.3;
            color: #333;
            margin-bottom: 0.878vw;
            margin-top: 0px;
        }

        .img-error-hansd img {
            height: 75px;
            margin-bottom: 20px;
            /* filter: brightness(0) invert(1);*/
        }

        .content-wrapper p span {
            font-weight: 600;
        }

        .container .actions {
            display: flex;
            gap: 0.878vw;
            flex-wrap: wrap;
            justify-content: center;
            /* width: 27.818vw; */
            /* min-width: 380px; */
        }

        @media screen and (max-width: 1199px) {
            .btn {
                padding: 8px 9.5px;
                gap: 8px;
                font-size: 14px;
                line-height: 20px;
                border-radius: 6px;
            }

            .btn svg {
                width: 24px;
                height: 24px;
            }

            .container .bg-left svg {
                width: 111px;
                height: 40px;
            }

            .content-wrapper {
                max-width: 1056px;
            }

            .content-wrapper .block-content {
                width: 500px;
            }

            .content-wrapper h1 {
                font-size: 28px;
                line-height: 36px;
                margin-bottom: 12px;
            }

            .content-wrapper p {
                font-size: 16px;
                line-height: 20px;
                margin-bottom: 26px;
            }

            .content-wrapper .block-img img {
                width: 690px;
                height: 370px;
            }

            .container .bg-left {
                display: none;
            }

            .content-wrapper {
                max-width: 100%;
                padding: 0 20px;
            }
        }

        @media screen and (max-width: 991px) {
            .content-wrapper .block-img {
                display: none;
            }

            .content-wrapper .block-content {
                text-align: center;
                max-width: 100%;
            }

            .container .actions {
                justify-content: center;
                margin: 0 auto;
                max-width: 280px;
                min-width: 280px;
                gap: 12px;
            }

            .btn {
                width: 100%;
                max-width: 280px;
                justify-content: center;
            }

            .btn.full {
                max-width: 280px;
                min-width: 280px;
            }
        }

        @media screen and (max-width: 475px) {
            .content-wrapper p br {
                display: none;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <span class="bg-left">
            <svg viewBox="0 0 111 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path
                    d="M110.11 30.93C110.08 33.16 109.16 35.17 107.69 36.64C106.2 38.12 104.15 39.05 101.87 39.05H8.23999C3.68999 39.05 0 35.37 0 30.81C0 28.53 0.919983 26.48 2.41998 24.99C3.90998 23.5 5.95999 22.57 8.23999 22.57H14.79C17.4 22.57 19.52 20.45 19.52 17.84C19.52 15.23 17.4 13.11 14.79 13.11H12.32C8.86001 13.11 5.80002 10.54 5.52002 7.09001C5.36002 5.08001 6.10998 3.21 7.41998 1.92C8.60998 0.729998 10.25 0 12.06 0H70.65C74.27 0 77.21 2.94 77.21 6.55C77.21 8.36 76.48 10 75.29 11.19C74.1 12.38 72.46 13.11 70.65 13.11H68.54C65.93 13.11 63.81 15.23 63.81 17.84C63.81 20.45 65.93 22.57 68.54 22.57H101.59C106.18 22.57 110.18 26.33 110.11 30.93Z"
                    fill="#F2F9FF" />
            </svg>
        </span>
        <div class="content-wrapper">
            <div class="block-content">
                <div class="img-error-hansd">
                    <img src="https://bivaco.com/storage/setting/2/bivaco_laptrinh.png" alt="bivaco_laptrinh">
                </div>
                <h1>Hết hạn dùng thử</h1>
                <p>
                    <span>{{ url('/') }}</span> đã hết hạn dùng thử 7 ngày. <br />
                    Để tiếp tục sử dụng phần mềm, vui lòng liên hệ ngay <br />với BIVACO để được hỗ trợ bạn nhé.
                </p>
                <div class="actions">
                    <a href="tel:{{ normalize_phone(get_setting('admin_phone', null, '0904.19.2828')) }}"
                        class="btn btn-outline">
                        <svg width="25" height="24" viewBox="0 0 25 24" fill="none"
                            xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M18.207 12.293C17.816 11.902 17.184 11.902 16.793 12.293L15.199 13.887C14.46 13.667 13.081 13.167 12.207 12.293C11.333 11.419 10.833 10.04 10.613 9.30101L12.207 7.70701C12.598 7.31601 12.598 6.68401 12.207 6.29301L8.20703 2.29301C7.81603 1.90201 7.18403 1.90201 6.79303 2.29301L4.08103 5.00501C3.70103 5.38501 3.48703 5.90701 3.49503 6.44001C3.51803 7.86401 3.89503 12.81 7.79303 16.708C11.691 20.606 16.637 20.982 18.062 21.006C18.067 21.006 18.085 21.006 18.09 21.006C18.618 21.006 19.117 20.798 19.495 20.42L22.207 17.708C22.598 17.317 22.598 16.685 22.207 16.294L18.207 12.293ZM18.08 19.005C16.832 18.984 12.562 18.649 9.20703 15.293C5.84103 11.927 5.51503 7.64201 5.49503 6.41901L7.50003 4.41401L10.086 7.00001L8.79303 8.29301C8.55403 8.53101 8.45203 8.87501 8.52103 9.20501C8.54503 9.32001 9.13203 12.047 10.792 13.707C12.452 15.367 15.179 15.954 15.294 15.978C15.627 16.049 15.968 15.946 16.206 15.707L17.5 14.414L20.086 17L18.08 19.005Z"
                                fill="#0088FF" />
                        </svg>

                        <span>Hotline:
                            <strong>{{ format_phone(get_setting('admin_phone', null, '0904.19.2828')) }}</strong></span>

                    </a>
                    <a href="mailto:{{ get_setting('admin_email', null, 'sale@bivaco.net') }}" class="btn btn-outline">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                            xmlns="http://www.w3.org/2000/svg">
                            <path fill-rule="evenodd" clip-rule="evenodd"
                                d="M2 9.1324C2 8.42987 2.3686 7.77886 2.97101 7.41741L10.971 2.61741C11.6044 2.23739 12.3956 2.23739 13.029 2.61741L21.029 7.41741C21.6314 7.77886 22 8.42987 22 9.1324V20C22 21.1046 21.1046 22 20 22H4C2.89543 22 2 21.1046 2 20V9.1324ZM20 9.86854V20H4V9.86854L12 15.2019L20 9.86854ZM18.6835 8.3425L12 4.3324L5.31649 8.3425L12 12.7982L18.6835 8.3425Z"
                                fill="#0088FF" />
                        </svg>
                        <span class="__cf_email__" data-cfemail="3c4f494c4c534e487c4f5d4c53124a52">
                            {{ get_setting('admin_email', null, 'sale@bivaco.net') }}</span>
                    </a>
                </div>
            </div>
            <div class="block-img">
                <img src="{{ asset('assets/images/img-expired.svg') }}" alt="Hết hạn sử dụng" />
            </div>
        </div>
    </div>

</body>

</html>
