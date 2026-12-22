Internal Server Error

Copy as Markdown
RuntimeException
app/Services/WhatsApp/WhatsAppCloudApiClient.php:69
Authentication Error

LARAVEL
13.48.0
PHP
8.5.12
UNHANDLED
CODE 0
500
POST
http://localhost:8000/customer/login/otp

Exception trace
App\Services\WhatsApp\WhatsAppCloudApiClient->throwIfFailed(object(Illuminate\Http\Client\Response))
app/Services/WhatsApp/WhatsAppCloudApiClient.php:69

64            return;
65        }
66
67        $message = data_get($response->json(), 'error.message', 'WhatsApp API request failed.');
68
69        throw new \RuntimeException(is_string($message) ? $message : 'WhatsApp API request failed.');
70    }
71}
72
App\Services\WhatsApp\WhatsAppCloudApiClient->throwIfFailed(object(Illuminate\Http\Client\Response))
app/Services/WhatsApp/WhatsAppCloudApiClient.php:58

App\Services\WhatsApp\WhatsAppCloudApiClient->sendAuthenticationOtp(string, string)
app/Notifications/Channels/WhatsAppOtpChannel.php:25

7 vendor frames

App\Models\User->notify(object(App\Notifications\CustomerOtpNotification))
app/Domains/Identity/Actions/IssueCustomerOtp.php:50

App\Domains\Identity\Actions\IssueCustomerOtp->handle(string, object(App\Http\Requests\Auth\RequestCustomerOtpRequest))
app/Http/Controllers/Auth/CustomerAuthController.php:27

67 vendor frames

Illuminate\Foundation\Application->handleRequest(object(Illuminate\Http\Request))
public/index.php:20

1 vendor frame

Queries
1-10 of 18
mysql
select * from `sessions` where `id` = 'QAzSh2pW18FMnBTlVI4Jl5d1Rfzy3zIk86e7qWIL' limit 1
3.03ms
mysql
select * from `cache` where `key` in ('laravel-cache-d37d7202526054506991d4629e5cb236')
1.16ms
mysql
delete from `cache` where `key` in ('laravel-cache-d37d7202526054506991d4629e5cb236', 'laravel-cache-illuminate:cache:flexible:created:d37d7202526054506991d4629e5cb236') and `expiration` <= 1797916129
13.15ms
mysql
select * from `cache` where `key` in ('laravel-cache-cba4a2dc67e0955644b33cc697f6fbe7')
1.08ms
mysql
select * from `cache` where `key` in ('laravel-cache-d37d7202526054506991d4629e5cb236:timer')
0.94ms
mysql
delete from `cache` where `key` in ('laravel-cache-d37d7202526054506991d4629e5cb236:timer', 'laravel-cache-illuminate:cache:flexible:created:d37d7202526054506991d4629e5cb236:timer') and `expiration` <= 1797916129
6.13ms
mysql
insert ignore into `cache` (`key`, `value`, `expiration`) values ('laravel-cache-d37d7202526054506991d4629e5cb236:timer', 'i:1797916189;', 1797916189)
6.29ms
mysql
select * from `cache` where `key` in ('laravel-cache-d37d7202526054506991d4629e5cb236')
0.99ms
mysql
insert ignore into `cache` (`key`, `value`, `expiration`) values ('laravel-cache-d37d7202526054506991d4629e5cb236', 'i:0;', 1797916189)
5.75ms
mysql
select * from `cache` where `key` = 'laravel-cache-d37d7202526054506991d4629e5cb236' limit 1 for update
1.07ms


1
2


Headers
host
localhost:8000
connection
keep-alive
content-length
23
sec-ch-ua-platform
"Linux"
x-xsrf-token
eyJpdiI6Im1QcUQyMS9vei9ES2tUMlpwa3dJR2c9PSIsInZhbHVlIjoiWU94Z0FaZHhzRXJPV1VRLzIyQkZJT2l3L3IrNEdzOFJjZ3lnRmNXa3h2d1NXeTg5NWwvTkJDYVVUUU1VVXIrUkJLVnU4UmVWWnI3OVJiSW5vcHA3ZitMRENLcm1yVEY4UFZyZUI1Q1VSMFVaUjV6MzlTUmNmTmxGMStPMFU2RXMiLCJtYWMiOiI3OTBkNzAzNTc2M2E2Y2UyNDcxOWI5NGIzYTA4YjVhNjdmZjFhZTdlZmIyMGIzMzc1MDg0MGJjYzJjNmQ3YTkwIiwidGFnIjoiIn0=
x-inertia-version
6ab7546018b54ec434fcc1e81cf1057f
sec-ch-ua
"Google Chrome";v="159", "Not/A)Brand";v="8", "Chromium";v="159"
x-inertia
true
sec-ch-ua-mobile
?0
x-requested-with
XMLHttpRequest
user-agent
Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36
accept
text/html, application/xhtml+xml
content-type
application/json
origin
http://localhost:8000
sec-fetch-site
same-origin
sec-fetch-mode
cors
sec-fetch-dest
empty
referer
http://localhost:8000/customer/login
accept-encoding
gzip, deflate, br, zstd
accept-language
en-US,en;q=0.9
cookie
appearance=system; XSRF-TOKEN=eyJpdiI6Im1QcUQyMS9vei9ES2tUMlpwa3dJR2c9PSIsInZhbHVlIjoiWU94Z0FaZHhzRXJPV1VRLzIyQkZJT2l3L3IrNEdzOFJjZ3lnRmNXa3h2d1NXeTg5NWwvTkJDYVVUUU1VVXIrUkJLVnU4UmVWWnI3OVJiSW5vcHA3ZitMRENLcm1yVEY4UFZyZUI1Q1VSMFVaUjV6MzlTUmNmTmxGMStPMFU2RXMiLCJtYWMiOiI3OTBkNzAzNTc2M2E2Y2UyNDcxOWI5NGIzYTA4YjVhNjdmZjFhZTdlZmIyMGIzMzc1MDg0MGJjYzJjNmQ3YTkwIiwidGFnIjoiIn0%3D; laravel-session=eyJpdiI6IldKVkZxUGFHWTFFQ2Y5U01wQmd5a3c9PSIsInZhbHVlIjoiZG9GY1FBMnZES21NSlZIQ05CdWpRUHJ2UlZEMEl3K1N2VTlBR05nQ09iUllnbDlPNlEzRjR4QmpuU0Q1Q3BYQnlud3VWNFBVeXVzMzV3REFReVI4WWJ2UklJZHVIK0h3Z3BkSWpuR0hNWFdxeVZCV0VvQWFHSEZhb1RtSi92c3MiLCJtYWMiOiIxM2ZjYWYyMTc2NzY3MGE1ZGQyODNlMzdmMjI0Yzg0MWJmMDQ4NDMzMjU4NDA2M2VkZWM3YzgxNjEwMjBiYzI2IiwidGFnIjoiIn0%3D
Body
{
    "phone": "+2348055956140"
}
Routing
controller
App\Http\Controllers\Auth\CustomerAuthController@requestOtp
route name
customer.login.otp
middleware
web, guest:web, throttle:customer-otp
Routing parameters
// No routing parameters
