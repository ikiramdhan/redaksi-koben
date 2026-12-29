#!/usr/bin/env bash
# Mengaktifkan email. Jalankan di server: bash email.sh
# Kata sandi mailbox diketik di sini, tidak tampil di layar, dan hanya disimpan di .env.
cd "$(dirname "$0")"
PHP="$HOME/bin/php"; [ -x "$PHP" ] || PHP=/opt/alt/php83/usr/bin/php; [ -x "$PHP" ] || PHP=php

read -rp "Alamat mailbox [noreply@kobennews.id]: " KOBEN_EMAIL
export KOBEN_EMAIL="${KOBEN_EMAIL:-noreply@kobennews.id}"
read -rsp "Kata sandi mailbox (tidak akan terlihat saat diketik): " KOBEN_SANDI; echo
export KOBEN_SANDI
read -rp "Kirim email percobaan ke alamat: " KOBEN_UJI
export KOBEN_UJI

"$PHP" artisan koben:email
