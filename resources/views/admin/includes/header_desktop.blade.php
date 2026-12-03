        <header class="header-desktop">
          <div class="section__content section__content--p30">
            <div class="container-fluid">
              <div class="header-wrap">
                <button class="sidebar-toggle js-sidebar-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false" aria-controls="main-sidebar"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
                <form class="form-header" role="search" onsubmit="return false"><i class="fa-solid fa-magnifying-glass form-header__icon" aria-hidden="true"></i>
                  <input class="au-input au-input--xl" type="search" name="search" placeholder="Search anything…" aria-label="Search"><kbd class="form-header__hint" aria-hidden="true">⌘K</kbd>
                </form>
                <div class="header-button">
                  <div class="noti-wrap">
                    <div class="noti__item js-item-menu" role="button" tabindex="0" aria-haspopup="true" aria-label="Messages"><i class="fa-solid fa-comment-dots"></i><span class="quantity">1</span>
                      <div class="mess-dropdown js-dropdown">
                        <div class="mess__title">
                          <p>You have 2 news message</p>
                        </div>
                        <div class="mess__item">
                          <div class="image img-cir img-40"><img src="{{ asset('assets/admin/images/icon/avatar-06.jpg') }}" alt="Michelle Moreno"></div>
                          <div class="content">
                            <h6>Michelle Moreno</h6>
                            <p>Have sent a photo</p><span class="time">3 min ago</span>
                          </div>
                        </div>
                        <div class="mess__item">
                          <div class="image img-cir img-40"><img src="{{ asset('assets/admin/images/icon/avatar-04.jpg') }}" alt="Diane Myers"></div>
                          <div class="content">
                            <h6>Diane Myers</h6>
                            <p>You are now connected on message</p><span class="time">Yesterday</span>
                          </div>
                        </div>
                        <div class="mess__footer"><a href="#">View all messages</a></div>
                      </div>
                    </div>
                    <div class="noti__item js-item-menu" role="button" tabindex="0" aria-haspopup="true" aria-label="Emails"><i class="fa-solid fa-envelope"></i><span class="quantity">1</span>
                      <div class="email-dropdown js-dropdown">
                        <div class="email__title">
                          <p>You have 3 New Emails</p>
                        </div>
                        <div class="email__item">
                          <div class="image img-cir img-40"><img src="{{ asset('assets/admin/images/icon/avatar-06.jpg') }}" alt="Cynthia Harvey"></div>
                          <div class="content">
                            <p>Meeting about new dashboard...</p><span>Cynthia Harvey, 3 min ago</span>
                          </div>
                        </div>
                        <div class="email__item">
                          <div class="image img-cir img-40"><img src="{{ asset('assets/admin/images/icon/avatar-05.jpg') }}" alt="Cynthia Harvey"></div>
                          <div class="content">
                            <p>Meeting about new dashboard...</p><span>Cynthia Harvey, Yesterday</span>
                          </div>
                        </div>
                        <div class="email__item">
                          <div class="image img-cir img-40"><img src="{{ asset('assets/admin/images/icon/avatar-04.jpg') }}" alt="Cynthia Harvey"></div>
                          <div class="content">
                            <p>Meeting about new dashboard...</p><span>Cynthia Harvey, January 15, 2025</span>
                          </div>
                        </div>
                        <div class="email__footer"><a href="#">See all emails</a></div>
                      </div>
                    </div>
                    <div class="noti__item js-item-menu" role="button" tabindex="0" aria-haspopup="true" aria-label="Notifications"><i class="fa-solid fa-bell"></i><span class="quantity">3</span>
                      <div class="notifi-dropdown js-dropdown">
                        <div class="notifi__title">
                          <p>You have 3 Notifications</p>
                        </div>
                        <div class="notifi__item">
                          <div class="bg-c1 img-cir img-40"><i class="fa-solid fa-envelope-open"></i></div>
                          <div class="content">
                            <p>You got a email notification</p><span class="date">January 15, 2025 14:30</span>
                          </div>
                        </div>
                        <div class="notifi__item">
                          <div class="bg-c2 img-cir img-40"><i class="fa-solid fa-id-card"></i></div>
                          <div class="content">
                            <p>Your account has been blocked</p><span class="date">January 15, 2025 14:30</span>
                          </div>
                        </div>
                        <div class="notifi__item">
                          <div class="bg-c3 img-cir img-40"><i class="fa-solid fa-file-lines"></i></div>
                          <div class="content">
                            <p>You got a new file</p><span class="date">January 15, 2025 14:30</span>
                          </div>
                        </div>
                        <div class="notifi__footer"><a href="#">All notifications</a></div>
                      </div>
                    </div>
                  </div>
                  <div class="account-wrap">
                    <div class="account-item clearfix js-item-menu">
                      <button class="account-trigger js-acc-btn" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="admin-account-menu">
                        <span class="image"><img src="{{ asset('assets/admin/images/icon/avatar-01.jpg') }}" alt="{{ auth()->user()->name }}"></span>
                        <span class="content"><span class="account-name">{{ auth()->user()->name }}</span></span>
                        <i class="fa-solid fa-chevron-down account-trigger__chevron" aria-hidden="true"></i>
                      </button>
                      <div id="admin-account-menu" class="account-dropdown js-dropdown" role="menu" aria-label="Account menu">
                        <div class="info clearfix">
                          <div class="image"><img src="{{ asset('assets/admin/images/icon/avatar-01.jpg') }}" alt="{{ auth()->user()->name }}"></div>
                          <div class="content">
                            <h5 class="name">{{ auth()->user()->name }}</h5>
                            <span class="email">{{ auth()->user()->email }}</span>
                          </div>
                        </div>
                        <div class="account-dropdown__body">
                          <div class="account-dropdown__item">
                            <a href="{{ route('admin.account.profile') }}" class="{{ request()->routeIs('admin.account.*') ? 'active' : '' }}" role="menuitem" @if(request()->routeIs('admin.account.*')) aria-current="page" @endif><i class="fa-solid fa-user" aria-hidden="true"></i><span>Account</span></a>
                          </div>
                          @can('settings.view')
                            <div class="account-dropdown__item">
                              <a href="{{ route('admin.settings.index') }}" class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" role="menuitem" @if(request()->routeIs('admin.settings.*')) aria-current="page" @endif><i class="fa-solid fa-gear" aria-hidden="true"></i><span>Setting</span></a>
                            </div>
                          @endcan
                          <div class="account-dropdown__item account-dropdown__item--disabled" aria-disabled="true">
                            <span><i class="fa-solid fa-sack-dollar" aria-hidden="true"></i><span>Billing</span><small>Not available</small></span>
                          </div>
                        </div>
                        <div class="account-dropdown__footer">
                          <form action="{{ route('admin.logout') }}" method="POST">
                            @csrf
                            <button class="account-menu-action" type="submit" role="menuitem"><i class="fa-solid fa-power-off" aria-hidden="true"></i><span>Đăng xuất</span></button>
                          </form>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </header>
