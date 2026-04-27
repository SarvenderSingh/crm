<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<div class="container d-flex align-items-center justify-content-center" style="min-height:100vh;background:#f5f7fa;">
    <div class="card shadow-lg p-4" style="max-width:420px;width:100%;border-radius:20px;">
        
        <div class="text-center mb-3">
            <h3 class="fw-bold">Forgot Password</h3>
            <p class="text-muted">Enter your email to receive OTP</p>
        </div>

        <form method="POST" action="send-reset.php">

            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input 
                    type="email" 
                    name="email" 
                    class="form-control form-control-lg"
                    placeholder="example@email.com"
                    required
                >
            </div>

            <button class="btn btn-primary w-100 btn-lg">
                Send OTP
            </button>

        </form>

        <div class="text-center mt-3">
            <a href="login.php" class="text-decoration-none">Back to Login</a>
        </div>

    </div>
</div>