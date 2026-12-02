<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>REKAP LOG ABSENSI PEGAWAI</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            @page { size: landscape; margin: 0.5cm; }
            .no-print { display: none !important; }
            body { background: white; padding: 0; }
            .report-container { box-shadow: none !important; border: none !important; padding: 0 !important; max-width: none !important; width: 100% !important; }
            table { border-collapse: collapse; width: 100%; border: 1.5px solid black; }
            th, td { border: 1px solid black !important; padding: 4px 6px !important; font-size: 9px !important; line-height: 1.2; }
            th { background-color: #f0f0f0 !important; color: black !important; font-weight: bold; text-transform: uppercase; }
        }
        .signature-space { height: 60px; }
        table { border-collapse: collapse; }
        th, td { border: 1px solid black; }
    </style>
</head>
<body class="bg-slate-50 p-4 md:p-6 antialiased font-sans">
    <div class="report-container max-w-[297mm] mx-auto bg-white p-6 md:p-10 shadow-sm border border-slate-200 text-black">
        
        <!-- Professional KOP (Letterhead) -->
        <div class="flex items-center justify-center gap-6 mb-2">
            <div class="flex-shrink-0">
                <img src="{{ asset('assets/images/logo-pterm.png') }}" class="h-20 w-auto object-contain" onerror="this.src='{{ asset('assets/images/logo-pdam.png') }}'">
            </div>
            <div class="text-center">
                <h1 class="text-lg font-bold uppercase leading-tight">PERUSAHAAN UMUM DAERAH AIR MINUM</h1>
                <h1 class="text-2xl font-black uppercase leading-none tracking-tight">TIRTA PERWIRA</h1>
                <h2 class="text-lg font-bold uppercase leading-tight tracking-wide">KABUPATEN PURBALINGGA</h2>
                <p class="text-[10px] mt-1 italic">Jl. Let. Jend. S.Parman No. 62 Kedung Menjangan. Purbalingga (53316).</p>
            </div>
        </div>

        <!-- Heavy Divider Line -->
        <div class="border-b-[3px] border-black mb-0.5"></div>
        <div class="border-b border-black mb-6"></div>

        <!-- Document Title -->
        <div class="text-center mb-6">
            <h3 class="text-base font-bold uppercase decoration-1 underline underline-offset-4">REKAPITULASI LOG ABSENSI MESIN (DATA MENTAH)</h3>
            <p class="text-xs mt-1">Periode: {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y') }}</p>
        </div>

        <!-- Summary Context -->
        <div class="mb-4 grid grid-cols-2 text-[10px]">
            <div class="space-y-1">
                <div class="flex gap-1">
                    <span class="font-bold w-24">Filter Pegawai</span>
                    <span>: {{ $singleEmployee ?: 'Semua Pegawai' }}</span>
                </div>
                <div class="flex gap-1">
                    <span class="font-bold w-24">Filter Mesin</span>
                    <span>: {{ $singleMachine ?: 'Semua Mesin' }}</span>
                </div>
            </div>
            <div class="text-right space-y-1">
                <div class="flex gap-1 justify-end">
                    <span class="font-bold">Total Baris Rekap</span>
                    <span>: {{ count($records) }} Hari</span>
                </div>
                <div class="text-[9px] italic text-gray-500">Dicetak melalui Sistem Informasi Kepegawaian (SIP)</div>
            </div>
        </div>

        <!-- Log Table -->
        <div class="overflow-x-auto mb-8">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-100 text-[9px] font-bold">
                        <th class="px-2 py-1.5 border border-slate-400 w-10 text-center">NO</th>
                        <th class="px-2 py-1.5 border border-slate-400 w-20 text-center">TANGGAL</th>
                        <th class="px-2 py-1.5 border border-slate-400 w-16 text-center">HARI</th>
                        <th class="px-2 py-1.5 border border-slate-400 w-12 text-center">PIN</th>
                        <th class="px-2 py-1.5 border border-slate-400 text-left">NAMA PEGAWAI</th>
                        <th class="px-2 py-1.5 border border-slate-400 w-16 text-center">JAM MASUK</th>
                        <th class="px-2 py-1.5 border border-slate-400 w-16 text-center">JAM PULANG</th>
                        <th class="px-2 py-1.5 border border-slate-400 w-20 text-center">STATUS HARIAN</th>
                        <th class="px-2 py-1.5 border border-slate-400 text-center">LOKASI/MESIN</th>
                        <th class="px-2 py-1.5 border border-slate-400 w-16 text-center">KET.</th>
                    </tr>
                </thead>
                <tbody class="text-[9px]">
                    @forelse($records as $index => $log)
                    @php
                        $hasIn = !empty($log->check_in_time);
                        $hasOut = !empty($log->check_out_time);
                    @endphp
                    <tr>
                        <td class="px-2 py-1.5 text-center border border-slate-300">{{ $index + 1 }}</td>
                        <td class="px-2 py-1.5 text-center border border-slate-300 font-mono">{{ \Carbon\Carbon::parse($log->date)->format('d/m/Y') }}</td>
                        <td class="px-2 py-1.5 text-center border border-slate-300 font-bold uppercase tracking-tighter">{{ $log->hari_indonesia }}</td>
                        <td class="px-2 py-1.5 text-center border border-slate-300 font-mono">{{ $log->pin }}</td>
                        <td class="px-2 py-1.5 text-left border border-slate-300 font-bold uppercase">{{ $log->employee_name }}</td>
                        <td class="px-2 py-1.5 text-center border border-slate-300 font-bold font-mono">{{ $log->check_in_time ?? '-' }}</td>
                        <td class="px-2 py-1.5 text-center border border-slate-300 font-bold font-mono">{{ $log->check_out_time ?? '-' }}</td>
                        <td class="px-2 py-1.5 text-center border border-slate-300">
                            @if($hasIn && $hasOut)
                                <span class="text-emerald-700 font-black text-[8px]">HADIR LENGKAP</span>
                            @elseif($hasIn || $hasOut)
                                <span class="text-amber-700 font-black text-[8px]">HADIR PARSIAL</span>
                            @else
                                <span class="text-slate-600 font-black text-[8px]">TIDAK ADA LOG</span>
                            @endif
                        </td>
                        <td class="px-2 py-1.5 text-center border border-slate-300">
                            <div class="leading-tight">{{ $log->machine_name ?? '-' }}</div>
                            <div class="text-[7px] text-gray-400">{{ $log->office_location_name ?? '-' }}</div>
                        </td>
                        <td class="px-2 py-1.5 text-center border border-slate-300">
                            @if($hasIn && $hasOut)
                                <span class="text-emerald-600 text-[10px]">●</span>
                            @else
                                <span class="bg-amber-100 text-amber-800 text-[7px] px-1 rounded font-bold border border-amber-200">PERLU CEK</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="py-10 text-center italic text-gray-400 border">Sistem tidak menemukan data log absensi untuk filter ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Summary Footer & Signature -->
        <div class="flex justify-between items-start mt-8">
            <div class="text-[9px] italic text-gray-400">
                <p>Keterangan:</p>
                <ul class="list-disc pl-3">
                    <li><b>Data Rekap Harian</b>: Satu baris mewakili satu pegawai pada satu tanggal.</li>
                    <li><b>Jam Masuk</b>: Diambil dari scan paling awal tipe masuk (0/3/4) pada hari tersebut.</li>
                    <li><b>Jam Pulang</b>: Diambil dari scan paling akhir tipe keluar (1/2/5) pada hari tersebut.</li>
                </ul>
                <p class="mt-4 text-[8px]">Dicetak oleh: {{ auth()->user()->name }} | {{ now()->translatedFormat('d/m/Y H:i:s') }} WIB</p>
            </div>
            <div class="w-56 text-center">
                <p class="text-[10px] mb-0.5">Purbalingga, {{ now()->translatedFormat('d F Y') }}</p>
                <p class="text-[10px] font-bold uppercase mb-0.5">Mengetahui/Menyetujui,</p>
                <div class="signature-space"></div>
                <div class="border-b border-black w-44 mx-auto mb-1"></div>
                <p class="text-[9px] font-bold uppercase tracking-widest leading-none">Pejabat Berwenang</p>
            </div>
        </div>

        <!-- Floating Controls (No-Print) -->
        <div class="fixed bottom-6 right-6 flex gap-2 no-print">
            <button onclick="window.print()" class="bg-black text-white px-6 py-2.5 rounded shadow-xl font-bold flex items-center gap-2 hover:bg-slate-800 transition transform hover:-translate-y-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                CETAK PDF
            </button>
            <button onclick="window.close()" class="bg-white text-slate-500 px-4 py-2.5 rounded shadow font-bold border border-slate-200 hover:bg-slate-50 transition">
                TUTUP
            </button>
        </div>
    </div>
</body>
</html>
