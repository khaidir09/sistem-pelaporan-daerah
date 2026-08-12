<div class="app-sidebar-menu">
    <div class="h-100" data-simplebar>

        <!--- Sidemenu -->
        <div id="sidebar-menu">

            <div class="logo-box">
                <a href="index.html" class="logo logo-dark">
                    <span class="logo-lg">
                        <img src="{{ asset('backend/assets/images/sepeda.png')}}" alt="" height="48">
                    </span>
                </a>
            </div>

            <ul id="side-menu" class="mt-2">
            
                <li class="menu-title">Menu</li>

                <li>
                    <a href="{{ route('dashboard') }}" class="tp-link">
                        <i data-feather="home"></i>
                        <span> Dashboard </span>
                    </a>
                </li>
                <li class="{{ Request::is('laporan*') ? 'menuitem-active' : '' }}">
                    <a href="{{ route('laporan.index') }}" class="tp-link">
                        <i data-feather="file-text"></i>
                        <span> Laporan IKK </span>
                    </a>
                </li>
                @if (Auth::user()->hasRole('User'))
                    @if (Auth::user()->agency?->spmMasters()->exists())
                        <li class="{{ Request::is('spm*') ? 'menuitem-active' : '' }}">
                            <a href="{{ route('spm.index') }}" class="tp-link">
                                <i data-feather="bar-chart-2"></i>
                                <span> Capaian SPM </span>
                            </a>
                        </li>
                    @endif
                    <li class="{{ Request::is('lkpj*') ? 'menuitem-active' : '' }}">
                        <a href="{{ route('lkpj.index') }}" class="tp-link">
                            <i data-feather="folder"></i>
                            <span> Dokumen LKPJ </span>
                        </a>
                    </li>
                @endif
                @if (Auth::user()->hasRole('Super Admin'))
                    <li class="{{ Request::is('rekap/spm') ? 'menuitem-active' : '' }}">
                        <a href="{{ route('spm.rekap') }}" class="tp-link">
                            <i data-feather="bar-chart-2"></i>
                            <span> Rekap SPM </span>
                        </a>
                    </li>
                    <li class="{{ Request::is('rekap/lkpj') ? 'menuitem-active' : '' }}">
                        <a href="{{ route('lkpj.rekap') }}" class="tp-link">
                            <i data-feather="folder"></i>
                            <span> Rekap LKPJ </span>
                        </a>
                    </li>
                @endif
                @if (Auth::user()->hasRole('Super Admin') || Auth::user()->hasRole('APIP'))
                    <li class="{{ Request::is('riwayat-penilaian') ? 'menuitem-active' : '' }}">
                        <a href="{{ route('riwayat-penilaian') }}" class="tp-link">
                            <i data-feather="activity"></i>
                            <span> Riwayat Penilaian</span>
                        </a>
                    </li>
                @endif
                @if (Auth::user()->hasRole('Super Admin'))
                    <li class="{{ Request::is('master*') ? 'menuitem-active' : '' }}">
                        <a href="#Master" data-bs-toggle="collapse" class="{{ Request::is('master*') ? '' : 'collapsed' }}" aria-expanded="{{ Request::is('master*') ? 'true' : 'false' }}">
                            <i data-feather="database"></i>
                            <span>Data Master</span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse {{ Request::is('master*') ? 'show' : '' }}" id="Master">
                            <ul class="nav-second-level">
                                <li class="{{ Request::is('master/category-matter*') ? 'active' : '' }}">
                                    <a href="{{ route('category_matter.index') }}" class="tp-link">Kategori Urusan</a>
                                </li>
                                <li class="{{ Request::is('master/urusan*') ? 'active' : '' }}">
                                    <a href="{{ route('urusan.index') }}" class="tp-link">Urusan</a>
                                </li>
                                <li class="{{ Request::is('master/outcome*') ? 'active' : '' }}">
                                    <a href="{{ route('outcome.index') }}" class="tp-link">IKK Outcome</a>
                                </li>
                                <li class="{{ Request::is('master/spm*') ? 'active' : '' }}">
                                    <a href="{{ route('spm-master.index') }}" class="tp-link">Indikator SPM</a>
                                </li>
                                <li class="{{ Request::is('master/skpd*') ? 'active' : '' }}">
                                    <a href="{{ route('skpd.index') }}" class="tp-link">SKPD</a>
                                </li>
                                <li class="{{ Request::is('master/pengguna*') ? 'menuitem-active' : '' }}">
                                    <a href="{{ route('all.admin') }}" class="tp-link">Manajemen Pengguna</a>
                                </li>
                                <li class="{{ Request::is('setting/system*') ? 'menuitem-active' : '' }}">
                                    <a href="{{ route('system.setting.index') }}" class="tp-link">Pengaturan Sistem</a>
                                </li>
                            </ul>
                        </div>
                    </li>
                @endif
            </ul>

        </div>
        <!-- End Sidebar -->

        <div class="clearfix"></div>

    </div>
</div>