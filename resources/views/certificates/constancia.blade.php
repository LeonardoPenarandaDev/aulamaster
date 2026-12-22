<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Constancia de estudio</title>
    <style>
        @page { margin: 150px 80px 140px 80px; }
        body { font-family: Helvetica, Arial, sans-serif; color: #111827; font-size: 12.5px; line-height: 1.55; }

        .letterhead-top { position: fixed; top: -150px; left: -80px; right: -80px; height: 110px; }
        .letterhead-top .band { height: 96px; background: {{ $brandColor }}; }
        .letterhead-top .stripe { height: 10px; background: {{ $accentColor }}; width: 35%; margin-left: 65%; }
        .letterhead-top .logo-box { position: absolute; top: 18px; left: 40px; background: #ffffff; padding: 8px 14px; border-radius: 6px; }
        .letterhead-top .logo-box img { height: 44px; }
        .letterhead-top .brand-name { position: absolute; top: 34px; left: 40px; color: #ffffff; font-size: 22px; font-weight: bold; letter-spacing: 1px; }
        .letterhead-top .brand-name.with-logo { left: 140px; }

        .letterhead-bottom { position: fixed; bottom: -140px; left: -80px; right: -80px; height: 120px; }
        .letterhead-bottom .contact { position: absolute; bottom: 44px; left: 40px; font-size: 10.5px; color: #4b5563; }
        .letterhead-bottom .contact div { margin: 2px 0; }
        .letterhead-bottom .contact .dot { color: {{ $accentColor }}; font-weight: bold; }
        .letterhead-bottom .band { position: absolute; bottom: 0; left: 0; right: 0; height: 22px; background: {{ $brandColor }}; }
        .letterhead-bottom .stripe { position: absolute; bottom: 0; right: 0; width: 28%; height: 34px; background: {{ $accentColor }}; }

        .watermark { position: fixed; top: 160px; left: 90px; width: 380px; opacity: 0.06; }

        .legal { text-align: center; font-style: italic; font-size: 12px; margin-top: 10px; }
        .legal p { margin: 0; }
        .heading { text-align: center; font-weight: bold; margin: 38px 0 34px; }
        .text { text-align: justify; margin: 0; }
        .details { margin-top: 22px; border-collapse: collapse; width: 100%; }
        .details td { padding: 2px 0; vertical-align: top; }
        .details td.label { font-weight: bold; width: 165px; }
        .details td.wide { font-weight: bold; }
        .closing { margin-top: 36px; text-align: justify; }
        .regards { margin-top: 22px; }
        .signature { margin-top: 70px; }
        .signature .line { width: 230px; border-top: 1px solid #111827; margin-bottom: 4px; }
        .signature .name, .signature .title { font-weight: bold; text-transform: uppercase; }
        .signature a { color: #1d4ed8; text-decoration: underline; font-weight: bold; }
    </style>
</head>
<body>
    @php
        $student = $enrollment->student;
        $level = $enrollment->level;
        $approved = $enrollment->status === 'aprobada';
        $levelsText = $programLevels->count() > 1
            ? $programLevels->slice(0, -1)->implode(', ').' y '.$programLevels->last()
            : $programLevels->implode('');
        $signerEmail = $institution->signer_email ?: $institution->email;
    @endphp

    <div class="letterhead-top">
        <div class="band"></div>
        <div class="stripe"></div>
        @if ($logoPath)
            <div class="logo-box"><img src="{{ $logoPath }}" alt="Logo"></div>
        @endif
        <div class="brand-name {{ $logoPath ? 'with-logo' : '' }}">{{ Str::upper($institution->name) }}</div>
    </div>

    <div class="letterhead-bottom">
        <div class="contact">
            @if ($institution->phone)<div><span class="dot">&bull;</span> {{ $institution->phone }}</div>@endif
            @if ($institution->website)<div><span class="dot">&bull;</span> {{ $institution->website }}</div>@endif
            @if ($institution->address)<div><span class="dot">&bull;</span> {{ $institution->address }}</div>@endif
        </div>
        <div class="band"></div>
        <div class="stripe"></div>
    </div>

    @if ($logoPath)
        <img class="watermark" src="{{ $logoPath }}" alt="">
    @endif

    <div class="legal">
        <p>{{ Str::upper($institution->name) }}.</p>
        @foreach ($letterheadLines as $line)
            <p>{{ $line }}</p>
        @endforeach
        @if ($letterheadLines->isEmpty() && $institution->tax_id)
            <p>NIT {{ $institution->tax_id }}</p>
        @endif
    </div>

    <div class="heading">HACE CONSTAR QUE:</div>

    <p class="text">
        <strong>{{ $student->name }}</strong>,
        identificado(a) con {{ Str::lower($documentTypeLabel) }} <strong>N.º {{ $student->document ?: '—' }}</strong>
        {{ $approved ? 'estuvo vinculado(a)' : 'se encuentra vinculado(a)' }} a {{ $institution->name }}
        en el programa de <strong>{{ Str::upper($programName) }}</strong>@if ($programLevels->isNotEmpty()), con un total de {{ $programLevels->count() }} {{ $programLevels->count() === 1 ? 'nivel' : 'niveles' }} ({{ $levelsText }})@endif.
    </p>

    <table class="details">
        <tr><td class="label">Modalidad:</td><td>{{ $modality }}</td></tr>
        @if ($weeklyHours !== '')
            <tr><td class="label">Intensidad horaria:</td><td>{{ $weeklyHours }} horas semanales</td></tr>
        @endif
        @if ($schedule)
            <tr><td class="label">Jornada:</td><td>{{ $schedule }}</td></tr>
        @endif
        <tr><td class="label">{{ $approved ? 'Nivel aprobado:' : 'Nivel actual:' }}</td><td>{{ $level->name }}</td></tr>
        @if ($enrollment->start_date)
            <tr><td class="label">Fecha de inicio:</td><td>{{ $enrollment->start_date->locale('es')->translatedFormat('d \d\e F \d\e\l Y') }}</td></tr>
        @endif
        @if ($endDate)
            <tr><td class="wide" colspan="2">Fecha de finalización de nivel {{ $level->class_group ?: $level->name }}: <span style="font-weight: normal;">{{ $endDate->locale('es')->translatedFormat('d \d\e F \d\e\l Y') }}</span></td></tr>
        @endif
    </table>

    <p class="closing">
        La presente se expide a solicitud de la parte interesada, se firma
        @if ($institution->city) en la ciudad de {{ $institution->city }}, @endif
        {{ $issuedAtText }}@if ($addressedTo), dirigida a <strong>{{ $addressedTo }}</strong>@endif.
    </p>

    <p class="regards">Atentamente,</p>

    <div class="signature">
        <div class="line"></div>
        @if ($institution->signer_name)
            <div class="name">{{ $institution->signer_name }}</div>
        @endif
        @if ($institution->signer_title)
            <div class="title">{{ $institution->signer_title }}</div>
        @endif
        @if ($signerEmail)
            <a href="mailto:{{ $signerEmail }}">{{ $signerEmail }}</a>
        @endif
    </div>
</body>
</html>
