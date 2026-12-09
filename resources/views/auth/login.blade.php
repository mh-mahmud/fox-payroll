<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign in | Fox Payroll</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/media/logos/fox-technologies.jpg') }}">
    <style>
        :root {
            color-scheme: light;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: #17233c;
            background: #f3f6fb;
            font-synthesis: none;
            text-rendering: optimizeLegibility;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-width: 320px;
            min-height: 100vh;
            margin: 0;
        }

        .login-page {
            display: grid;
            min-height: 100vh;
            grid-template-columns: minmax(0, 1fr) minmax(420px, 0.88fr);
            background: #fff;
        }

        .brand-panel {
            position: relative;
            display: flex;
            min-height: 100vh;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            padding: clamp(32px, 6vw, 88px);
            color: #fff;
            background:
                radial-gradient(ellipse at 16% 90%, rgba(52, 198, 185, 0.22), transparent 38%),
                linear-gradient(145deg, #10264b 0%, #142e5a 55%, #1b4770 100%);
        }

        .brand-panel::before,
        .brand-panel::after {
            position: absolute;
            width: 440px;
            height: 440px;
            border: 1px solid rgba(255, 255, 255, 0.09);
            border-radius: 50%;
            content: "";
            pointer-events: none;
        }

        .brand-panel::before {
            right: -210px;
            bottom: -180px;
        }

        .brand-panel::after {
            right: -125px;
            bottom: -95px;
            width: 270px;
            height: 270px;
        }

        .brand,
        .brand-copy,
        .brand-footer {
            position: relative;
            z-index: 1;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 13px;
            width: fit-content;
            color: inherit;
            text-decoration: none;
        }

        .brand img {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: #fff;
            object-fit: contain;
        }

        .brand-name {
            display: block;
            font-size: 17px;
            font-weight: 750;
            letter-spacing: 0.01em;
        }

        .brand-caption {
            display: block;
            margin-top: 3px;
            color: #c3d2e7;
            font-size: 12px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .brand-copy {
            max-width: 590px;
            margin: 70px 0;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 22px;
            color: #a9ddd7;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.13em;
            text-transform: uppercase;
        }

        .eyebrow::before {
            width: 22px;
            height: 2px;
            background: #62d0bf;
            content: "";
        }

        .brand-copy h1 {
            max-width: 550px;
            margin: 0;
            font-size: clamp(42px, 5.3vw, 72px);
            font-weight: 650;
            letter-spacing: -0.055em;
            line-height: 1.08;
        }

        .brand-copy p {
            max-width: 440px;
            margin: 23px 0 0;
            color: #c3d2e7;
            font-size: 16px;
            line-height: 1.8;
        }

        .feature-list {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin: 34px 0 0;
            padding: 0;
            list-style: none;
        }

        .feature-list li {
            padding: 9px 13px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 999px;
            color: #e2ebf6;
            font-size: 12px;
        }

        .brand-footer {
            color: #aebfd5;
            font-size: 12px;
        }

        .form-panel {
            display: grid;
            min-height: 100vh;
            place-items: center;
            padding: 48px 32px;
            background:
                radial-gradient(ellipse at 100% 0%, rgba(53, 121, 177, 0.07), transparent 36%),
                #fff;
        }

        .login-card {
            width: min(100%, 430px);
        }

        .mobile-brand {
            display: none;
        }

        .form-heading {
            margin-bottom: 34px;
        }

        .form-heading h2 {
            margin: 0;
            color: #17233c;
            font-size: 32px;
            font-weight: 700;
            letter-spacing: -0.04em;
        }

        .form-heading p {
            margin: 10px 0 0;
            color: #718096;
            font-size: 14px;
            line-height: 1.6;
        }

        .status-message {
            margin-bottom: 20px;
            padding: 12px 14px;
            border: 1px solid;
            border-radius: 10px;
            font-size: 13px;
            line-height: 1.5;
        }

        .status-message--success {
            border-color: #b7e5d0;
            color: #176b48;
            background: #effaf4;
        }

        .status-message--error {
            border-color: #f0c4c4;
            color: #a13d3d;
            background: #fff5f5;
        }

        .field {
            margin-bottom: 21px;
        }

        .field label {
            display: block;
            margin-bottom: 8px;
            color: #29364c;
            font-size: 13px;
            font-weight: 650;
        }

        .field input {
            display: block;
            width: 100%;
            min-height: 50px;
            padding: 0 15px;
            border: 1px solid #dce3ed;
            border-radius: 10px;
            outline: none;
            color: #17233c;
            background: #fff;
            font: inherit;
            font-size: 14px;
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }

        .field input::placeholder {
            color: #a0aaba;
        }

        .field input:focus {
            border-color: #387ba0;
            box-shadow: 0 0 0 3px rgba(56, 123, 160, 0.13);
        }

        .field input.is-invalid {
            border-color: #c34f4f;
        }

        .field-error {
            margin: 7px 0 0;
            color: #a13d3d;
            font-size: 12px;
        }

        .form-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 2px 0 25px;
        }

        .remember-option {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            color: #657187;
            font-size: 13px;
            cursor: pointer;
        }

        .remember-option input {
            width: 16px;
            height: 16px;
            margin: 0;
            accent-color: #1b4770;
        }

        .submit-button {
            display: flex;
            width: 100%;
            min-height: 52px;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: 10px;
            color: #fff;
            background: #173c66;
            box-shadow: 0 8px 18px rgba(23, 60, 102, 0.16);
            font: inherit;
            font-size: 14px;
            font-weight: 650;
            cursor: pointer;
            transition: background 150ms ease, transform 150ms ease;
        }

        .submit-button:hover {
            transform: translateY(-1px);
            background: #102f53;
        }

        .submit-button:focus-visible {
            outline: 3px solid rgba(56, 123, 160, 0.35);
            outline-offset: 3px;
        }

        .form-note {
            margin: 25px 0 0;
            color: #8a95a6;
            font-size: 12px;
            line-height: 1.6;
            text-align: center;
        }

        @media (max-width: 850px) {
            .login-page {
                grid-template-columns: minmax(0, 0.85fr) minmax(380px, 1fr);
            }

            .brand-panel {
                padding: 40px;
            }

            .brand-copy h1 {
                font-size: clamp(40px, 6vw, 58px);
            }
        }

        @media (max-width: 680px) {
            .login-page {
                display: block;
                background: #f3f6fb;
            }

            .brand-panel {
                display: none;
            }

            .form-panel {
                min-height: 100vh;
                padding: 32px 22px;
                background:
                    radial-gradient(ellipse at 100% 0%, rgba(53, 121, 177, 0.08), transparent 42%),
                    #f3f6fb;
            }

            .login-card {
                max-width: 460px;
                padding: 34px 26px;
                border: 1px solid #e8edf4;
                border-radius: 18px;
                background: #fff;
                box-shadow: 0 18px 50px rgba(28, 48, 77, 0.08);
            }

            .mobile-brand {
                display: flex;
                margin-bottom: 36px;
                color: #173c66;
            }

            .mobile-brand .brand-caption {
                color: #718096;
            }

            .form-heading h2 {
                font-size: 29px;
            }
        }

        @media (max-width: 380px) {
            .login-card {
                padding: 28px 20px;
            }
        }
    </style>
</head>
<body>
    <main class="login-page">
        <section class="brand-panel" aria-label="Fox Payroll">
            <a class="brand" href="{{ route('login') }}" aria-label="Fox Payroll home">
                <img src="{{ asset('assets/media/logos/fox-technologies.jpg') }}" alt="">
                <span>
                    <span class="brand-name">Fox Payroll</span>
                    <span class="brand-caption">People operations</span>
                </span>
            </a>

            <div class="brand-copy">
                <span class="eyebrow">Your workplace, in one place</span>
                <h1>Make work run a little smoother.</h1>
                <p>Sign in to manage your workday, stay connected with your team, and keep everything moving.</p>
                <ul class="feature-list" aria-label="Available tools">
                    <li>People</li>
                    <li>Attendance</li>
                    <li>Payroll</li>
                </ul>
            </div>

            <div class="brand-footer">&copy; {{ date('Y') }} Fox Technologies</div>
        </section>

        <section class="form-panel" aria-labelledby="login-title">
            <div class="login-card">
                <a class="brand mobile-brand" href="{{ route('login') }}" aria-label="Fox Payroll home">
                    <img src="{{ asset('assets/media/logos/fox-technologies.jpg') }}" alt="">
                    <span>
                        <span class="brand-name">Fox Payroll</span>
                        <span class="brand-caption">People operations</span>
                    </span>
                </a>

                <div class="form-heading">
                    <h2 id="login-title">Welcome back</h2>
                    <p>Enter your work credentials to access your account.</p>
                </div>

                @if (session('success'))
                    <div class="status-message status-message--success" role="status">{{ session('success') }}</div>
                @endif

                @if (session('error'))
                    <div class="status-message status-message--error" role="alert">{{ session('error') }}</div>
                @endif

                <form method="post" action="{{ route('login.post') }}">
                    @csrf

                    <div class="field">
                        <label for="email">Work email</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="you@company.com"
                            autocomplete="username"
                            autofocus
                            required
                            class="@error('email') is-invalid @enderror"
                            @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                        >
                        @error('email')
                            <p class="field-error" id="email-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="password">Password</label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                            class="@error('password') is-invalid @enderror"
                            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                        >
                        @error('password')
                            <p class="field-error" id="password-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-options">
                        <label class="remember-option" for="remember">
                            <input id="remember" type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                            <span>Remember me</span>
                        </label>
                    </div>

                    <button class="submit-button" type="submit">Sign in to your account</button>
                </form>

                <p class="form-note">Secure access for administrators, agents, and employees.</p>
            </div>
        </section>
    </main>
</body>
</html>
