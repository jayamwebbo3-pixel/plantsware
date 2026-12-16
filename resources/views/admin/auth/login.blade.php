<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Plantsware</title>
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('assets/images/fav-icon.png') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            margin: 0;
            background-color: #f0f4f8; /* Soft light gray/blue background */
            color: #333;
        }
        .login-card-wrapper {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            width: 100%;
            max-width: 950px;
        }
        .illustration-side {
            background-color: #f8fbf9; /* Very light green */
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
        }
        .illustration-side img {
            max-width: 100%;
            height: auto;
            border-radius: 12px;
            /* Subtly separate image from background */
            box-shadow: 0 4px 15px rgba(0,0,0,0.04);
        }
        .form-side {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 50px 40px;
            background-color: #ffffff;
        }
        .login-wrapper {
            width: 100%;
            max-width: 380px;
        }
        .login-header {
            text-align: center;
            margin-bottom: 35px;
        }
        .login-header img {
            height: 60px;
            margin-bottom: 20px;
        }
        .form-label {
            font-weight: 600;
            color: #4a5568;
            margin-bottom: 8px;
            font-size: 0.95rem;
        }
        .input-group {
            box-shadow: 0 2px 5px rgba(0,0,0,0.02);
            border-radius: 8px;
        }
        .input-group-text {
            background-color: #f1f8ee; /* Light green tint */
            border: 1px solid #e2e8f0;
            border-right: none;
            color: #2e6a39;
            border-radius: 8px 0 0 8px;
        }
        .form-control {
            border: 1px solid #e2e8f0;
            border-left: none;
            padding: 14px 16px;
            border-radius: 0 8px 8px 0;
            background-color: #f8fafc;
        }
        .form-control:focus {
            border-color: #2e6a39;
            background-color: #ffffff;
            box-shadow: 0 0 0 3px rgba(46, 106, 57, 0.1);
        }
        .btn-login {
            background-color: #2e6a39;
            border: none;
            padding: 14px;
            font-weight: 700;
            font-size: 1.1rem;
            width: 100%;
            border-radius: 8px;
            margin-top: 15px;
            color: white;
            transition: all 0.3s ease;
        }
        .btn-login:hover {
            background-color: #1b8744;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(46, 106, 57, 0.2);
        }
        .input-group .btn-outline-secondary {
            border-left: none;
            background: #f8fafc;
            color: #a0aec0;
            border: 1px solid #e2e8f0;
            border-radius: 0 8px 8px 0;
        }
        .input-group .btn-outline-secondary:hover {
            color: #4a5568;
            background: #e2e8f0;
        }
        /* Hide browser-default password reveal icons */
        ::-ms-reveal, ::-ms-clear {
            display: none !important;
        }
    </style>
</head>
<body>
    <div class="d-flex align-items-center justify-content-center min-vh-100 p-3">
        <div class="login-card-wrapper row g-0">
            <!-- Left Side: Illustration -->
            <div class="col-md-6 d-none d-md-flex illustration-side">
                <img src="{{ asset('assets/images/admin-login-illustration.png') }}" alt="Plantsware Admin Login">
            </div>

            <!-- Right Side: Form -->
            <div class="col-md-6 form-side">
                <div class="login-wrapper">
                    <div class="login-header">
                         <img src="{{ asset('assets/images/logo-1.png') }}" alt="Plantsware Logo">
                    </div>

                    @if(session('success'))
                        <div class="alert alert-success border-0 bg-success bg-opacity-10 text-success rounded-3">{{ session('success') }}</div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger border-0 bg-danger bg-opacity-10 text-danger rounded-3">
                            <ul class="mb-0 ps-3">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.login.post') }}">
                        @csrf
                        <div class="mb-4">
                            <label for="username" class="form-label">Username</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                <input type="text" class="form-control" id="username" name="username" value="{{ old('username') }}" placeholder="Enter admin username" required autofocus>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" placeholder="••••••••" required>
                                <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-login">
                            Login
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('togglePassword').addEventListener('click', function (e) {
            const password = document.getElementById('password');
            const icon = this.querySelector('i');
            if (password.type === 'password') {
                password.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                password.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    </script>
</body>
</html>

