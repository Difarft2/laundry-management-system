#!/bin/bash
DB_HOST=$(grep DB_HOST backend/.env | cut -d= -f2)
DB_PORT=$(grep DB_PORT backend/.env | cut -d= -f2)
DB_DATABASE=$(grep DB_DATABASE backend/.env | cut -d= -f2)
DB_USERNAME=$(grep DB_USERNAME backend/.env | cut -d= -f2)
DB_PASSWORD=$(grep DB_PASSWORD backend/.env | cut -d= -f2)

echo "Host: $DB_HOST"
echo "Port: $DB_PORT"
echo "Database: $DB_DATABASE"
echo "Username: $DB_USERNAME"
echo "Password: $DB_PASSWORD"

echo "=== Testing connection to $DB_DATABASE ==="
mariadb -u $DB_USERNAME -p$DB_PASSWORD -h $DB_HOST -P $DB_PORT -e "USE $DB_DATABASE; SHOW TABLES;" 2>&1 | head -20