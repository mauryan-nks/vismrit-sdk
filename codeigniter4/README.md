# Vismrit CodeIgniter 4 SDK (`vismrit/sdk-codeigniter4`)

Native CI4 Configuration, Service (`Services::vismrit()`), Library, and Helpers (`vismrit_sdk()`).

## Configuration (`.env`)

```dotenv
VISMRIT_API_KEY=your_workspace_api_key
VISMRIT_PROPERTY_API_KEY=optional_vts_pub_key
```

## Usage in Any Controller

```php
helper('vismrit');

$sdk = \Vismrit\CodeIgniter4\Config\Services::vismrit();
$meta = $sdk->meta->connections('whatsapp-official');
$ver  = vismrit_license_verify('MYAPP', 'EVS-KEY-123', 'example.com', true);
```
