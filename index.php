<?php

declare(strict_types=1);
require __DIR__ . '/vendor/autoload.php';

function ensureDirs(): void
{
    foreach (['storage', 'storage/uploads', 'storage/models'] as $dir) {
        $path = __DIR__ . DIRECTORY_SEPARATOR . $dir;
        if (!is_dir($path)) @mkdir($path, 0777, true);
    }
}
ensureDirs();
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Prediksi Kelulusan PNP (TA/Vokasi)</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px)
            }

            to {
                opacity: 1;
                transform: translateY(0)
            }
        }

        .animate-fadeIn {
            animation: fadeIn 0.8s ease-out forwards;
        }

        .card-glow:hover {
            box-shadow: 0 10px 25px -5px rgba(59, 130, 246, 0.2), 0 8px 10px -6px rgba(59, 130, 246, 0.1);
        }

        .card-glow-dark:hover {
            box-shadow: 0 10px 25px -5px rgba(17, 24, 39, 0.2), 0 8px 10px -6px rgba(17, 24, 39, 0.1);
        }
    </style>
</head>

<body class="bg-gray-50 text-gray-800 min-h-screen flex items-center justify-center p-6 md:p-12">
    <div class="bg-white rounded-3xl shadow-2xl overflow-hidden max-w-5xl w-full animate-fadeIn border border-gray-100">
        <div class="p-8 md:p-16 flex flex-col md:flex-row items-center justify-between gap-8 bg-gradient-to-br from-blue-50 to-indigo-50">
            <div class="md:w-1/2 text-center md:text-left">
                <h1 class="text-4xl md:text-6xl font-extrabold text-blue-800 leading-tight mb-2">
                    🎓 Prediksi Kelulusan Mahasiswa
                </h1>
                <p class="text-lg md:text-xl text-gray-600 mt-4">
                    Aplikasi sederhana berbasis <span class="font-bold text-blue-600">PHP-ML</span> untuk memprediksi kelulusan.
                </p>
                <div class="mt-8 flex gap-4 justify-center md:justify-start">
                    <a href="pages/train.php" class="inline-flex items-center px-6 py-3 border border-transparent text-base font-semibold rounded-full shadow-sm text-white bg-blue-600 hover:bg-blue-700 transition duration-300 transform hover:-translate-y-1">
                        Latih Model
                    </a>
                    <a href="pages/predict.php" class="inline-flex items-center px-6 py-3 border border-gray-300 text-base font-semibold rounded-full text-gray-800 bg-white hover:bg-gray-100 transition duration-300 transform hover:-translate-y-1">
                        Mulai Prediksi
                    </a>
                </div>
            </div>
            <div class="md:w-1/2 flex justify-center md:justify-end">
                <img src="image/hero-image.png" alt="Ilustrasi mahasiswa belajar" class="w-full md:max-w-md rounded-2xl shadow-xl">
            </div>
        </div>

        <div class="p-8 md:p-16 border-t border-gray-100">
            <div class="text-center mb-10">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-800">
                    Proses Mudah dalam 2 Langkah
                </h2>
                <p class="mt-2 text-md text-gray-500">
                    Sistem ini bekerja dengan efisien dan intuitif.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="p-8 bg-blue-50 rounded-2xl border border-blue-100 shadow-md transition-all duration-300 hover:shadow-lg card-glow">
                    <div class="flex items-center mb-4">
                        <div class="bg-blue-600 text-white rounded-full h-12 w-12 flex items-center justify-center text-xl font-bold">
                            1
                        </div>
                        <h3 class="text-2xl font-semibold text-blue-800 ml-4">Latih Model</h3>
                    </div>
                    <p class="text-gray-600">
                        Unggah file CSV Anda untuk melatih model prediksi. Pastikan data sudah sesuai dengan spesifikasi yang kami tentukan.
                    </p>
                    <a href="pages/train.php" class="mt-4 inline-block text-blue-600 font-medium hover:underline">
                        Lihat Selengkapnya &rarr;
                    </a>
                </div>

                <div class="p-8 bg-gray-800 rounded-2xl border border-gray-700 shadow-md transition-all duration-300 hover:shadow-lg card-glow-dark">
                    <div class="flex items-center mb-4">
                        <div class="bg-gray-50 text-gray-800 rounded-full h-12 w-12 flex items-center justify-center text-xl font-bold">
                            2
                        </div>
                        <h3 class="text-2xl font-semibold text-gray-50 ml-4">Prediksi Mahasiswa</h3>
                    </div>
                    <p class="text-gray-300">
                        Setelah model dilatih, Anda bisa menginput data mahasiswa untuk mendapatkan hasil prediksi kelulusannya.
                    </p>
                    <a href="pages/predict.php" class="mt-4 inline-block text-gray-50 font-medium hover:underline">
                        Lihat Selengkapnya &rarr;
                    </a>
                </div>
            </div>
        </div>

        <div class="p-8 md:p-16 border-t border-gray-100">
            <h3 class="text-3xl font-bold text-gray-800 mb-6">
                📚 Spesifikasi Dataset
            </h3>
            <p class="text-gray-600 mb-6">
                Pastikan file CSV Anda memiliki format kolom berikut. Label harus berada di kolom terakhir.
            </p>
            <div class="bg-gray-50 rounded-xl p-8 border border-gray-200">
                <ul class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 text-gray-700 font-medium">
                    <li class="flex items-center">
                        <span class="text-blue-500 text-lg mr-2">✓</span> <code class="bg-gray-200 px-2 py-1 rounded">ipk</code> (0.00–4.00)
                    </li>
                    <li class="flex items-center">
                        <span class="text-blue-500 text-lg mr-2">✓</span> <code class="bg-gray-200 px-2 py-1 rounded">sks_lulus</code> (total SKS)
                    </li>
                    <li class="flex items-center">
                        <span class="text-blue-500 text-lg mr-2">✓</span> <code class="bg-gray-200 px-2 py-1 rounded">semester</code> (1–8)
                    </li>
                    <li class="flex items-center">
                        <span class="text-blue-500 text-lg mr-2">✓</span> <code class="bg-gray-200 px-2 py-1 rounded">kehadiran_persen</code> (0–100)
                    </li>
                    <li class="flex items-center">
                        <span class="text-blue-500 text-lg mr-2">✓</span> <code class="bg-gray-200 px-2 py-1 rounded">remedial</code> (0/1)
                    </li>
                    <li class="flex items-center">
                        <span class="text-blue-500 text-lg mr-2">✓</span> <code class="bg-gray-200 px-2 py-1 rounded">magang_selesai</code> (0/1)
                    </li>
                    <li class="flex items-center">
                        <span class="text-blue-500 text-lg mr-2">✓</span> <code class="bg-gray-200 px-2 py-1 rounded">ta_proposal_lulus</code> (0/1)
                    </li>
                    <li class="flex items-center font-bold text-blue-600">
                        <span class="text-blue-500 text-lg mr-2">✓</span> <code class="bg-blue-100 text-blue-800 px-2 py-1 rounded">status_lulus</code> (1=Lulus, 0=Belum)
                    </li>
                </ul>
            </div>
        </div>
    </div>
</body>

</html>