#!/usr/bin/env bash
# Backup saat terakhir kali sudah lewat 23 jam. Dicek tiap jam, jadi backup yang
# terlewat karena laptop tidur atau mati langsung dikejar setelah menyala.
while true; do
    if [[ -z "$(find "$BACKUP_DIR" -maxdepth 1 -name 'checksum-*.sha256' -mmin -1380)" ]]; then
        /skrip/backup.sh || echo "Backup gagal, dicoba lagi satu jam lagi." >&2
    fi
    sleep 3600
done
