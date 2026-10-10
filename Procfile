web: php artisan serve --host=0.0.0.0 --port=${PORT:-8000}
worker: php artisan queue:work redis --queue=notifications,default --sleep=1 --tries=3 --backoff=5,30,120 --timeout=120
scheduler: php artisan schedule:work
