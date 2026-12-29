@extends('layouts.app')

@section('title', 'Master NPHD')

@push('styles')
    <link href="{{ asset('css/proposal.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="page-shell">
        <div class="page-container">
            <header class="page-head">
                <div>
                    <p class="page-eyebrow">Manajemen Hibah</p>
                    <h1 class="page-title">Master NPHD</h1>
                    <p class="page-subtitle">
                        Halaman master data Naskah Perjanjian Hibah Daerah (NPHD).
                    </p>
                </div>
            </header>

            <section class="detail-card" aria-label="Data Master NPHD">
                <div class="proposal-empty">
                    <i class="bi bi-inbox" aria-hidden="true"></i>
                    <p>Belum ada data NPHD.</p>
                </div>
            </section>
        </div>
    </div>
@endsection
