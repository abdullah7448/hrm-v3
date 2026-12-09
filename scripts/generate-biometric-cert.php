<?php

$lanIp = $argv[1] ?? '192.168.0.218';
$certDir = dirname(__DIR__) . '/storage/app';
if (! is_dir($certDir)) {
    mkdir($certDir, 0755, true);
}

$cnfPath = $certDir . '/biometric-openssl.cnf';
$certPath = $certDir . '/biometric-cert.pem';
$keyPath = $certDir . '/biometric-key.pem';

$cnfContent = <<<CNF
[req]
distinguished_name = req_distinguished_name
x509_extensions = v3_req
prompt = no

[req_distinguished_name]
CN = {$lanIp}

[v3_req]
subjectAltName = @alt_names

[alt_names]
IP.1 = {$lanIp}
IP.2 = 127.0.0.1
DNS.1 = localhost
CNF;

file_put_contents($cnfPath, $cnfContent);

$cfg = [
    'config' => $cnfPath,
    'private_key_bits' => 2048,
    'private_key_type' => OPENSSL_KEYTYPE_RSA,
    'digest_alg' => 'sha256',
    'x509_extensions' => 'v3_req',
];

$priv = openssl_pkey_new($cfg);
if (! $priv) {
    fwrite(STDERR, 'OpenSSL key error: ' . openssl_error_string() . PHP_EOL);
    @unlink($cnfPath);
    exit(1);
}

$csr = openssl_csr_new(['commonName' => $lanIp], $priv, $cfg);
if (! $csr) {
    fwrite(STDERR, 'OpenSSL CSR error: ' . openssl_error_string() . PHP_EOL);
    @unlink($cnfPath);
    exit(1);
}

$x509 = openssl_csr_sign($csr, null, $priv, 3650, $cfg);
if (! $x509) {
    fwrite(STDERR, 'OpenSSL sign error: ' . openssl_error_string() . PHP_EOL);
    @unlink($cnfPath);
    exit(1);
}

openssl_x509_export_to_file($x509, $certPath);
openssl_pkey_export_to_file($priv, $keyPath, null, $cfg);
@unlink($cnfPath);

echo "Generated TLS cert ({$certPath}) and key ({$keyPath}) for {$lanIp}\n";
