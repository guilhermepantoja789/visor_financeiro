# Visor Financeiro 📊

**Visor Financeiro** é um sistema completo e intuitivo para gestão de finanças pessoais, desenvolvido com [Laravel 12](https://laravel.com), [Tailwind CSS](https://tailwindcss.com) e [Alpine.js](https://alpinejs.dev/).

Seu objetivo principal é fornecer um painel abrangente para acompanhar despesas, receitas, cartões de crédito, orçamentos e rendimentos de investimentos, permitindo um controle interativo e eficiente da sua vida financeira.

---

## 🚀 Principais Funcionalidades

- **Dashboard Resumo:** Visão geral da sua saúde financeira com saldos de contas, faturas em aberto, resumo de orçamentos e balanço do mês.
- **Gestão de Contas:** Controle de múltiplas contas bancárias ou carteiras de dinheiro, com saldo e histórico de movimentações.
- **Transações e Parcelamentos:** Registro simplificado de receitas e despesas. Suporte robusto a despesas parceladas, com gerenciamento facilitado de todo o grupo de parcelas.
- **Cartões de Crédito:** Cadastro de cartões, controle detalhado de faturas, abatimento de pagamentos manuais e ajuste flexível de datas de fechamento/vencimento.
- **Categorização:** Organização de suas transações através de categorias personalizáveis para relatórios mais apurados.
- **Controle de Orçamentos (Budgets):** Definição de limites e metas de gastos mensais por categoria. Conta com a facilidade de replicar e copiar orçamentos de semanas ou meses anteriores.
- **Investimentos e Rendimentos:** Acompanhamento de portfólio de investimentos com histórico de aportes/retiradas e atualização centralizada de rendimentos.

---

## 🛠️ Stack de Tecnologias

- **Backend:** PHP 8.2+, Laravel 12
- **Frontend:** Blade, Tailwind CSS 3, Alpine.js, Vite
- **Banco de Dados:** Compatível com MySQL / PostgreSQL / SQLite (via Eloquent ORM)
- **Autenticação:** Laravel Breeze / Middleware nativo do Laravel
- **Testes:** PHPUnit / PestPHP

---

## ⚙️ Pré-requisitos

Certifique-se de ter as seguintes ferramentas instaladas no seu ambiente de desenvolvimento:

- [PHP >= 8.2](https://www.php.net/)
- [Composer](https://getcomposer.org/)
- [Node.js e NPM](https://nodejs.org/)
- Servidor web e banco de dados à sua escolha (Laravel Herd, Laravel Sail, DBngin, XAMPP, etc.)

---

## 📦 Instalação e Configuração

Siga os passos abaixo para rodar o projeto localmente:

1. **Clone o repositório:**
   ```bash
   git clone https://github.com/guilhermepantoja789/visor_financeiro.git
   ```

2. **Instale as dependências do PHP:**
   ```bash
   composer install
   ```

3. **Copie o arquivo de variáveis de ambiente e configure-o:**
   ```bash
   cp .env.example .env
   ```
   > **Importante:** Abra o arquivo `.env` e ajuste as configurações do seu banco de dados (`DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).

4. **Gere a chave da aplicação:**
   ```bash
   php artisan key:generate
   ```

5. **Execute as migrações (e os seeders, se existirem dados iniciais):**
   ```bash
   php artisan migrate
   ```

6. **Instale as dependências do Node e processe os assets do Tailwind/Vite:**
   ```bash
   npm install
   npm run build
   # Para ambiente de desenvolvimento persistente, utilize: npm run dev
   ```

7. **Inicie o servidor local:**
   ```bash
   php artisan serve
   ```
   A aplicação estará disponível em `http://localhost:8000`.

---

## 🧪 Rodando os Testes

Este projeto conta com uma suíte de testes automatizados para garantir a persistência das regras de negócio. Para executá-los, utilize o comando:

```bash
php artisan test
```

---

## 🤝 Contribuição

Contribuições são sempre muito bem-vindas! Se você deseja ajudar a aperfeiçoar o Visor Financeiro:

1. Faça um *Fork* do projeto
2. Crie uma nova branch para a sua funcionalidade (`git checkout -b feature/MinhaFuncionalidade`)
3. Commit suas alterações (`git commit -m 'feat: Add MinhaFuncionalidade'`)
4. Envie o código para o repositório remoto (`git push origin feature/MinhaFuncionalidade`)
5. Abra um *Pull Request* detalhando o que foi feito.

---

## 📄 Licença

Este software é open-source e licenciado sob a [MIT License](https://opensource.org/licenses/MIT).

<br>

<p align="center">
  Desenvolvido com 💙 para facilitar a sua gestão e liberdade financeira.
</p>
