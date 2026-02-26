#!/bin/bash
# TollTrack Pro — Deployment Script
# Usage: ./deploy.sh

set -e

echo "=================================="
echo "TollTrack Pro - Deployment Script"
echo "=================================="

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

#Check if running from correct directory
if [ ! -f "composer.json" ]; then
    echo -e "${RED}Error: composer.json not found. Please run from project root.${NC}"
    exit 1
fi

echo -e "${YELLOW}1. Pulling latest code from repository...${NC}"
git pull origin main || git pull origin master || echo "Git pull skipped"

echo -e "${YELLOW}2. Installing PHP dependencies...${NC}"
composer install --no-dev --optimize-autoloader

echo -e "${YELLOW}3. Setting up environment...${NC}"
if [ ! -f ".env" ]; then
    cp .env.example .env
    echo -e "${YELLOW}Created .env from .env.example - Edit with production values${NC}"
fi

echo -e "${YELLOW}4. Setting file permissions...${NC}"
chmod 755 . -R
chmod 644 ./*.php
chmod 755 config/ controllers/ services/ models/ api/ database/ receipts/ logs/ -R
chmod 640 .env config/bootstrap.php
chmod 777 receipts/ logs/ -R

echo -e "${YELLOW}5. Creating necessary directories...${NC}"
mkdir -p receipts logs

echo -e "${YELLOW}6. Checking database...${NC}"
if [ -f "database/toll_db.sql" ]; then
    echo "Note: Import database/toll_db.sql manually or run:"
    echo "mysql -u root -p < database/toll_db.sql"
fi

echo -e "${YELLOW}7. Running health check...${NC}"
if command -v curl &> /dev/null; then
    HEALTH_CHECK=$(curl -s http://localhost/toll-system/health.php)
    echo "Health check: $HEALTH_CHECK"
else
    echo "Curl not found, skipping health check"
fi

echo -e "${YELLOW}8. Clearing cache...${NC}"
rm -rf storage/cache/* 2>/dev/null || echo "No cache to clear"

echo -e "${GREEN}=================================="
echo "Deployment Complete!"
echo "==================================${NC}"
echo ""
echo "Next steps:"
echo "1. Edit .env with production database credentials"
echo "2. Import database: mysql -u root -p toll_db < database/toll_db.sql"
echo "3. Test: http://your-domain/toll-system/login.php"
echo "4. Default credentials: admin@tolltrack.com / Admin@123"
