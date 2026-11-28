#!/bin/sh
# Example inputs are made up for illustration.
set -e
cd "$(dirname "$0")/.."
php bin/plan-quote --sends 5000 --api --annual
php bin/plan-quote --sends 80000 --prospects 20000 --clients 4 --lead-emails 3000 --import 6000 --months 3
php bin/plan-quote --sends 150000 --white-label --integrations --json
