<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Question API - Documentação</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <header class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">AI Question API</h1>
                    <p class="text-gray-600">API RESTful para gerenciamento de questões</p>
                </div>
            </div>
        </div>
    </header>

    <!-- Main content -->
    <main class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <!-- API Status -->
        <div class="bg-white rounded-lg shadow p-6 mb-8">
            <h2 class="text-xl font-semibold text-gray-900 mb-4">Status da API</h2>
            <div class="flex items-center space-x-4">
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-green-500 rounded-full mr-2"></div>
                    <span class="text-green-700 font-medium">Online</span>
                </div>
                <a href="/api/test" class="text-indigo-600 hover:text-indigo-500 text-sm">Testar API →</a>
            </div>
        </div>

        <!-- Endpoints -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Endpoints Públicos -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Endpoints Públicos</h2>
                
                <div class="space-y-4">
                    <div class="border-l-4 border-green-500 pl-4">
                        <div class="flex items-center mb-2">
                            <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-xs font-medium">GET</span>
                            <code class="ml-2 text-sm font-mono">/api/questions</code>
                        </div>
                        <p class="text-gray-600 text-sm">Listar todas as questões</p>
                    </div>

                    <div class="border-l-4 border-green-500 pl-4">
                        <div class="flex items-center mb-2">
                            <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-xs font-medium">GET</span>
                            <code class="ml-2 text-sm font-mono">/api/editais</code>
                        </div>
                        <p class="text-gray-600 text-sm">Listar todos os editais</p>
                    </div>

                    <div class="border-l-4 border-green-500 pl-4">
                        <div class="flex items-center mb-2">
                            <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-xs font-medium">GET</span>
                            <code class="ml-2 text-sm font-mono">/api/editais/{id}</code>
                        </div>
                        <p class="text-gray-600 text-sm">Exibir um edital específico</p>
                    </div>

                    <div class="border-l-4 border-green-500 pl-4">
                        <div class="flex items-center mb-2">
                            <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-xs font-medium">GET</span>
                            <code class="ml-2 text-sm font-mono">/api/editais/{id}/subjects</code>
                        </div>
                        <p class="text-gray-600 text-sm">Listar todos os <b>subjects</b> (disciplinas/assuntos) únicos das questões de um edital</p>
                    </div>

                    <div class="border-l-4 border-green-500 pl-4">
                        <div class="flex items-center mb-2">
                            <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-xs font-medium">GET</span>
                            <code class="ml-2 text-sm font-mono">/api/test</code>
                        </div>
                        <p class="text-gray-600 text-sm">Testar se a API está funcionando</p>
                    </div>

                    <div class="border-l-4 border-green-500 pl-4">
                        <div class="flex items-center mb-2">
                            <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-xs font-medium">GET</span>
                            <code class="ml-2 text-sm font-mono">/api/questions/subject/{subject}</code>
                        </div>
                        <p class="text-gray-600 text-sm">Listar todas as questões de um assunto (subject) específico</p>
                    </div>

                    <div class="border-l-4 border-green-500 pl-4">
                        <div class="flex items-center mb-2">
                            <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-xs font-medium">GET</span>
                            <code class="ml-2 text-sm font-mono">/api/editais/{id}/questions</code>
                        </div>
                        <p class="text-gray-600 text-sm">Listar todas as questões de um edital específico</p>
                    </div>

                    <div class="border-l-4 border-green-500 pl-4">
                        <div class="flex items-center mb-2">
                            <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-xs font-medium">GET</span>
                            <code class="ml-2 text-sm font-mono">/api/editais/{id}/questions/subject/{subject}</code>
                        </div>
                        <p class="text-gray-600 text-sm">Listar todas as questões de um assunto específico dentro de um edital</p>
                    </div>

                    <div class="border-l-4 border-blue-500 pl-4">
                        <div class="flex items-center mb-2">
                            <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-xs font-medium">POST</span>
                            <code class="ml-2 text-sm font-mono">/api/auth/register</code>
                        </div>
                        <p class="text-gray-600 text-sm">Registrar novo usuário</p>
                    </div>

                    <div class="border-l-4 border-blue-500 pl-4">
                        <div class="flex items-center mb-2">
                            <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-xs font-medium">POST</span>
                            <code class="ml-2 text-sm font-mono">/api/auth/login</code>
                        </div>
                        <p class="text-gray-600 text-sm">Fazer login</p>
                    </div>
                </div>
            </div>

            <!-- Endpoints Protegidos -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Endpoints Protegidos</h2>
                
                <div class="space-y-4">
                    <div class="border-l-4 border-yellow-500 pl-4">
                        <div class="flex items-center mb-2">
                            <span class="bg-yellow-100 text-yellow-800 px-2 py-1 rounded text-xs font-medium">GET</span>
                            <code class="ml-2 text-sm font-mono">/api/user</code>
                        </div>
                        <p class="text-gray-600 text-sm">Obter dados do usuário autenticado</p>
                    </div>

                    <div class="border-l-4 border-red-500 pl-4">
                        <div class="flex items-center mb-2">
                            <span class="bg-red-100 text-red-800 px-2 py-1 rounded text-xs font-medium">POST</span>
                            <code class="ml-2 text-sm font-mono">/api/editais</code>
                        </div>
                        <p class="text-gray-600 text-sm">Criar novo edital (admin/moderator)</p>
                    </div>

                    <div class="border-l-4 border-red-500 pl-4">
                        <div class="flex items-center mb-2">
                            <span class="bg-red-100 text-red-800 px-2 py-1 rounded text-xs font-medium">PUT</span>
                            <code class="ml-2 text-sm font-mono">/api/editais/{id}</code>
                        </div>
                        <p class="text-gray-600 text-sm">Atualizar edital (admin/moderator)</p>
                    </div>

                    <div class="border-l-4 border-red-500 pl-4">
                        <div class="flex items-center mb-2">
                            <span class="bg-red-100 text-red-800 px-2 py-1 rounded text-xs font-medium">DELETE</span>
                            <code class="ml-2 text-sm font-mono">/api/editais/{id}</code>
                        </div>
                        <p class="text-gray-600 text-sm">Excluir edital (apenas admin)</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Autenticação -->
        <div class="bg-white rounded-lg shadow p-6 mt-8">
            <h2 class="text-xl font-semibold text-gray-900 mb-4">Autenticação</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h3 class="font-medium text-gray-900 mb-2">Login</h3>
                    <div class="bg-gray-50 p-4 rounded">
                        <p class="text-sm text-gray-600 mb-2">Para fazer login, envie uma requisição POST para:</p>
                        <code class="text-xs bg-gray-100 p-2 rounded block">POST /api/auth/login</code>
                        <p class="text-sm text-gray-600 mt-2">Com o corpo:</p>
                        <pre class="text-xs bg-gray-100 p-2 rounded mt-1">{
  "email": "user@example.com",
  "password": "password123"
}</pre>
                    </div>
                </div>

                <div>
                    <h3 class="font-medium text-gray-900 mb-2">Registro</h3>
                    <div class="bg-gray-50 p-4 rounded">
                        <p class="text-sm text-gray-600 mb-2">Para registrar, envie uma requisição POST para:</p>
                        <code class="text-xs bg-gray-100 p-2 rounded block">POST /api/auth/register</code>
                        <p class="text-sm text-gray-600 mt-2">Com o corpo:</p>
                        <pre class="text-xs bg-gray-100 p-2 rounded mt-1">{
  "name": "Nome do Usuário",
  "email": "user@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}</pre>
                    </div>
                </div>
            </div>
        </div>

        <!-- Roles e Permissões -->
        <div class="bg-white rounded-lg shadow p-6 mt-8">
            <h2 class="text-xl font-semibold text-gray-900 mb-4">Roles e Permissões</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="border border-gray-200 rounded-lg p-4">
                    <h3 class="font-medium text-gray-900 mb-2">👤 User</h3>
                    <ul class="text-sm text-gray-600 space-y-1">
                        <li>• Visualizar questões</li>
                        <li>• Acessar dados do perfil</li>
                    </ul>
                </div>

                <div class="border border-gray-200 rounded-lg p-4">
                    <h3 class="font-medium text-gray-900 mb-2">🛡️ Moderator</h3>
                    <ul class="text-sm text-gray-600 space-y-1">
                        <li>• Todas as permissões de User</li>
                        <li>• Criar questões</li>
                        <li>• Editar questões</li>
                    </ul>
                </div>

                <div class="border border-gray-200 rounded-lg p-4">
                    <h3 class="font-medium text-gray-900 mb-2">👑 Admin</h3>
                    <ul class="text-sm text-gray-600 space-y-1">
                        <li>• Todas as permissões de Moderator</li>
                        <li>• Excluir questões</li>
                        <li>• Gerenciar usuários</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Usuários de Teste -->
        <div class="bg-white rounded-lg shadow p-6 mt-8">
            <h2 class="text-xl font-semibold text-gray-900 mb-4">Usuários de Teste</h2>
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Senha</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">admin@example.com</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">password123</td>
                            <td class="px-6 py-4 whitespace-nowrap"><span class="px-2 py-1 text-xs font-medium bg-red-100 text-red-800 rounded-full">Admin</span></td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">moderator@example.com</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">password123</td>
                            <td class="px-6 py-4 whitespace-nowrap"><span class="px-2 py-1 text-xs font-medium bg-yellow-100 text-yellow-800 rounded-full">Moderator</span></td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">user@example.com</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">password123</td>
                            <td class="px-6 py-4 whitespace-nowrap"><span class="px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded-full">User</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-8 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <p>&copy; 2024 AI Question API. Uma API RESTful para gerenciamento de questões.</p>
        </div>
    </footer>
</body>
</html> 