# 🅿️ Sistema de Cobrança de Estacionamento por Minutagem

Sistema web para controle e cobrança de estacionamento **por minuto**, com:

- 👥 **Três perfis de acesso**: Administrador, Operador e Cliente
- ⏱️ **Cobrança por minutagem** totalmente configurável (tarifa/min, tolerância grátis, valor mínimo, cobrança mínima de tempo, teto por 24h, arredondamento por minuto ou hora)
- 🧾 **Impressão** de comprovante de entrada e saída (ticket estilo cupom)
- 📱 **QR Code** em cada ticket, com **envio por e-mail** (SMTP configurável)
- 📊 **Relatórios** com filtros e exportação CSV
- 📲 Layout **mobile-first** (funciona bem no celular do operador)

Feito em **PHP + MySQL**, pronto para rodar no **XAMPP** em ambiente local — sem necessidade de Composer (as dependências já vêm empacotadas em `lib/`).

---

## ✅ Requisitos

- XAMPP com **PHP 8.0+** e **MySQL/MariaDB**
- Extensões PHP: `pdo_mysql`, `gd`, `mbstring`, `openssl` (todas já vêm no XAMPP)

## 🚀 Instalação no XAMPP

1. **Copie a pasta** do projeto para dentro de `xampp/htdocs/`, por exemplo:
   ```
   C:\xampp\htdocs\estacionamento
   ```
2. Inicie **Apache** e **MySQL** no painel do XAMPP.
3. **Importe o banco de dados**:
   - Abra http://localhost/phpmyadmin
   - Clique em **Importar** → selecione o arquivo `sql/schema.sql` → **Executar**
   - Isso cria o banco `estacionamento`, as tabelas e os dados iniciais.
4. **(Opcional) Ajuste a conexão**: o padrão do XAMPP é usuário `root` sem senha.
   Se o seu for diferente, edite `includes/config.php` ou crie `includes/config.local.php`:
   ```php
   <?php
   return [
       'db_user' => 'root',
       'db_pass' => 'sua_senha',
   ];
   ```
5. Acesse: **http://localhost/estacionamento/**

## 🔑 Acessos iniciais

| Perfil       | E-mail            | Senha         |
|--------------|-------------------|---------------|
| Administrador| `admin@local`     | `admin123`    |
| Operador     | `operador@local`  | `operador123` |
| Cliente      | `cliente@local`   | `cliente123`  |

> ⚠️ Troque as senhas em **Usuários** após o primeiro acesso.

---

## 🧭 Como usar

### Administrador
- **Tarifas**: define valor por minuto, tolerância grátis, valor/cobrança mínima, teto por 24h e arredondamento. Pode criar tarifas por tipo de veículo (Carro, Moto, etc.).
- **Configurações**: dados da empresa, moeda, fuso horário e **SMTP** para envio de e-mail.
- **Usuários**: cria/edita operadores, clientes e outros admins.
- **Relatórios**: filtra por período/status e exporta CSV.

### Operador
- **Nova Entrada**: registra placa, veículo e tarifa → gera ticket com QR Code (imprimível).
- **Pátio**: lista veículos estacionados e busca por placa/código.
- **Saída**: calcula automaticamente o tempo e o valor, registra pagamento e imprime o comprovante. Pode **enviar o QR Code por e-mail**.

### Cliente
- Consulta seus tickets e o QR Code (quando o operador informa o e-mail do cliente na entrada).
- Qualquer pessoa pode consultar um ticket lendo o **QR Code** (página pública `ticket.php`).

---

## ⚙️ Configuração de e-mail (QR Code)

Em **Configurações → E-mail (SMTP)**, ative o envio e informe os dados do seu provedor.
Exemplo para Gmail:

- Servidor: `smtp.gmail.com`
- Porta: `587`
- Segurança: `TLS`
- Usuário: seu e-mail
- Senha: uma **Senha de app** do Google (não a senha normal da conta)

---

## 📂 Estrutura

```
estacionamento/
├── index.php            # redireciona para login/painel
├── login.php / logout.php
├── ticket.php           # consulta pública via QR Code
├── qr.php               # gera a imagem PNG do QR Code
├── admin/               # painel, tarifas, configurações, usuários, relatórios
├── operator/            # pátio, entrada, saída, comprovante, envio de e-mail
├── client/              # tickets do cliente
├── includes/            # núcleo (config, db, auth, billing, settings, etc.)
├── lib/                 # PHPMailer + phpqrcode (empacotados)
├── assets/              # CSS (mobile-first) e JS
└── sql/schema.sql       # criação do banco + dados iniciais
```

## 🧮 Regra de cálculo

Para cada tarifa:
1. Tempo de permanência → minutos (arredondado por minuto ou por hora cheia).
2. Subtrai a **tolerância grátis**.
3. Aplica a **cobrança mínima de tempo** (se houver tempo a cobrar).
4. `valor = minutos_cobráveis × valor_por_minuto`.
5. Aplica o **valor mínimo**.
6. Aplica o **teto por 24h** (se configurado).
