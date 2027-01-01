# UniHub PHP

Native PHP implementation of UniHub Marketplace.

## Requirements

- PHP 8.2+
- Apache
- XAMPP or Laragon
- PHP cURL extension
- Existing Supabase project

## Setup

1. Place the project inside htdocs.
2. Copy .env.example to .env.
3. Configure Supabase URL.
4. Configure Supabase publishable/anon key.
5. Enable Apache mod_rewrite.
6. Enable PHP cURL.
7. Open http://localhost/unihub-php/

## Architecture

- Native PHP
- Lightweight MVC
- Supabase Auth
- Supabase REST API
- Supabase RPC
- PHP Sessions

## Security

- CSRF protection
- Output escaping
- Server-side sessions
- Environment variables
- Supabase RLS