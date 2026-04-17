# Laravel MSM SMS Package

[![Latest Version](https://img.shields.io/packagist/v/Shekili/msmsms.svg)](https://packagist.org/packages/Shekili/msmsms)
[![License](https://img.shields.io/github/license/Shekili/msmsms)](LICENSE)

**MSM.az** SMS Gateway üçün Laravel inteqrasiyası. HTTP və XML API dəstəyi, balans sorğusu, çatdırılma statusu yoxlaması daxildir.

---

## Quraşdırma

```bash
composer require Shekili/msmsms
```

### Config faylını publish edin

```bash
php artisan vendor:publish --tag=msm-sms-config
```

### Migration-u işə salın

Migration **avtomatik** yüklənir — əlavə publish lazım deyil:

```bash
php artisan migrate
```

Və ya faylı öz layihənizə kopyalamaq istəyirsinizsə:

```bash
php artisan vendor:publish --tag=msm-sms-migrations
php artisan migrate
```

### `.env` faylına əlavə edin

```env
MSM_SMS_USERNAME=your_username
MSM_SMS_API_KEY=your_api_key
MSM_SMS_SENDER_NAME=YourName
MSM_SMS_DRIVER=http   # http or xml
```

---

## İstifadə

### Tək nömrəyə SMS göndərmək (HTTP API)

```php
use Shekili\MsmSms\Facades\MsmSms;

$response = MsmSms::send('994501234567', 'Salam, bu test mesajıdır!');

if ($response->isSuccess()) {
    echo "Mesaj göndərildi. ID: " . $response->messageId;
    echo "Balans: " . $response->balance;
}
```

### Eyni mətni çox nömrəyə göndərmək (XML API)

```php
$response = MsmSms::sendToMany(
    ['994501234567', '994701234567', '994551234567'],
    'Bütün istifadəçilərə salam!'
);
```

### Hər nömrəyə fərqli mətn (XML API)

```php
$response = MsmSms::sendBulk([
    ['to' => '994501234567', 'text' => 'Salam Əli!'],
    ['to' => '994701234567', 'text' => 'Salam Aynur!'],
]);
```

### Mesaj statusunu yoxlamaq

```php
$status = MsmSms::checkStatus('526973');

echo $status['msisdn'];  // 994501234567
echo $status['status'];  // 2
echo MsmSms::statusLabel($status['status']); // Delivered
```

### Toplu göndərim statusu (Task ID ilə)

```php
$messages = MsmSms::checkTaskStatus('1141205172211');

foreach ($messages as $msg) {
    echo $msg['msisdn'] . ' → ' . MsmSms::statusLabel($msg['status']);
}
```

### Balans sorğusu

```php
$info = MsmSms::balance();
echo "Balans: " . $info['balance'];
echo "Tarix: "  . $info['date'];
```

---

## Status Kodları

| Kod | Açıqlama                             |
|-----|--------------------------------------|
| 0   | Pending (növbədə)                   |
| 1   | Enroute (operatora göndərilib)      |
| 2   | Delivered (çatdırılıb)              |
| 3   | Expired (vaxtı keçib)               |
| 5   | Undeliverable (çatdırıla bilmir)    |
| 8   | Rejected (rədd edilib)              |
| 9   | ExpiredLocal (24 saatda çatdırılmayıb) |

---

## SMS Logları

### Göndərilən SMS-ləri görmək

```php
use Shekili\MsmSms\Models\SmsLog;

// Bütün loglar
SmsLog::all();

// Yalnız çatdırılanlar
SmsLog::delivered()->get();

// Uğursuzlar
SmsLog::failed()->get();

// Konkret nömrə
SmsLog::forRecipient('994501234567')->latest()->get();
```

### Polimorfik əlaqə — logu modellə bağlamaq

SMS göndərərkən hansı modelə aid olduğunu qeyd edə bilərsiniz:

```php
$user = User::find(1);

MsmSms::send('994501234567', 'Sifarişiniz təsdiqləndi!', $user);
```

Sonra həmin istifadəçinin bütün SMS-lərini çəkmək üçün `HasSmsLogs` trait-i əlavə edin:

```php
// App\Models\User.php
use Shekili\MsmSms\Models\SmsLog;

public function smsLogs()
{
    return $this->morphMany(SmsLog::class, 'model');
}

// İstifadəsi:
$user->smsLogs()->delivered()->get();
```

### Status yeniləmək

```php
// checkStatus() avtomatik olaraq log cədvəlini yeniləyir
MsmSms::checkStatus('526973');

// Toplu göndərim statusu
MsmSms::checkTaskStatus('1141205172211');
```

---



```php
use Shekili\MsmSms\Exceptions\MsmSmsException;

try {
    $response = MsmSms::send('994501234567', 'Test');
} catch (MsmSmsException $e) {
    echo "Xəta kodu: " . $e->getErrorCode();
    echo "Xəta mətni: " . $e->getErrorText();
}
```

---

## Testlər

```bash
composer test
```

---

## Lisenziya

MIT
