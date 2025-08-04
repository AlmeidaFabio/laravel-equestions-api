<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificação de Email</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .verification-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            padding: 2rem;
            max-width: 500px;
            width: 100%;
            text-align: center;
        }
        .email-icon {
            font-size: 4rem;
            color: #667eea;
            margin-bottom: 1rem;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px 30px;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .alert {
            border-radius: 10px;
            border: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="verification-card">
                    <div class="email-icon">
                        📧
                    </div>
                    
                    <h2 class="mb-4">Verifique seu Email</h2>
                    
                    @if (session('status'))
                        <div class="alert alert-success" role="alert">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if (session('email'))
                        <div class="alert alert-info" role="alert">
                            <strong>Email enviado para:</strong> {{ session('email') }}
                        </div>
                    @endif

                    <p class="text-muted mb-4">
                        Antes de continuar, você precisa verificar seu endereço de email clicando no link que acabamos de enviar para você.
                    </p>

                    <p class="text-muted mb-4">
                        Se você não recebeu o email, verifique sua pasta de spam ou clique no botão abaixo para reenviar.
                    </p>

                    @auth
                        <form method="POST" action="{{ route('verification.resend') }}">
                            @csrf
                            <button type="submit" class="btn btn-primary">
                                Reenviar Email de Verificação
                            </button>
                        </form>
                    @else
                        <div class="alert alert-warning" role="alert">
                            <strong>Atenção:</strong> Você precisa estar logado para reenviar o email de verificação.
                        </div>
                        <a href="{{ route('login') }}" class="btn btn-primary">
                            Fazer Login
                        </a>
                    @endauth

                    <div class="mt-4">
                        <a href="{{ route('login') }}" class="text-decoration-none">
                            ← Voltar para o Login
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 