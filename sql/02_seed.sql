-- Akun awal. Password di-hash bcrypt lewat pgcrypto; hash $2a$ dari
-- crypt(gen_salt('bf')) bisa diverifikasi password_verify() di PHP.
-- psql -d sembako_a1 -f sql/02_seed.sql

CREATE EXTENSION IF NOT EXISTS pgcrypto;

INSERT INTO users (nama, username, password, role, sesi_jaga) VALUES
    ('Bu Sri',     'sri',   crypt('sri12345',   gen_salt('bf')), 'pemilik', NULL),
    ('Mas Ilham',  'ilham', crypt('ilham12345', gen_salt('bf')), 'penjaga', 'malam')
ON CONFLICT (username) DO NOTHING;
