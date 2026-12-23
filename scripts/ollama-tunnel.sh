#!/usr/bin/env bash
# ==============================================================================
# SOAL 1 - Setup Ollama di VPS & SSH Tunnel (Referensi Arsitektur VPS)
# ==============================================================================
# Catatan Mode Lokal (Workspace Saat Ini):
# Pengguna menjalankan proyek secara lokal TANPA VPS menggunakan model
# `qwen2.5-coder:3b` pada http://127.0.0.1:11434 (dikonfigurasi via .env).
# Perintah di bawah ini adalah perintah lengkap sesuai spesifikasi Soal 1
# apabila Ollama dijalankan di VPS dan diakses melalui SSH tunnel port 11435.
# ==============================================================================

# 1. Jalankan perintah berikut di VPS untuk instalasi Ollama & pull model:
curl -fsSL https://ollama.com/install.sh | sh
ollama pull qwen2.5-coder:7b

# 2. Jalankan perintah berikut di laptop staf untuk membuka SSH tunnel
#    (port lokal 11435 -> remote 127.0.0.1:11434 dengan keepalive 60 detik):
ssh -N -L 11435:127.0.0.1:11434 -o ServerAliveInterval=60 user@VPS_IP_ADDRESS

# 3. Verifikasi koneksi tunnel dari laptop staf:
curl http://127.0.0.1:11435/api/tags

# 4. Untuk mode lokal tanpa VPS (sesuai konfigurasi .env aktif):
curl http://127.0.0.1:11434/api/tags
