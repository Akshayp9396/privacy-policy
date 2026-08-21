@extends('layout')

@section('content')

<div class="row" style="margin-bottom: 15px;">
    <div class="col-md-12 text-right">
        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#createPolicyModal">
            <i class="fa fa-plus-circle"></i> Create New Policy Version
        </button>
    </div>
</div>

{{-- Global Alert Notifications --}}
@if($create_message)
    <div class="alert alert-{{ $create_message_type }} alert-dismissible fade in">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        {{ $create_message }}
    </div>
@endif

@if($table_message)
    <div class="alert alert-{{ $table_message_type }} alert-dismissible fade in">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        {{ $table_message }}
    </div>
@endif

<!-- Active Policy Live Status Card -->
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default" style="border-radius: 8px; border: 1px solid #e0e0e0; box-shadow: 0 2px 4px rgba(0,0,0,0.03);">
            <div class="panel-heading" style="background: #fafafa; border-bottom: 1px solid #eee; padding: 12px 20px; font-weight: 600; color: #555; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px;">
                CURRENTLY LIVE ACTIVE POLICY
            </div>
            <div class="panel-body" style="padding: 22px 25px;">
                @if(isset($activePolicy) && $activePolicy)
                    <?php
                        $actCode = is_array($activePolicy) ? $activePolicy['version_code'] : $activePolicy->version_code;
                        $actTitle = is_array($activePolicy) ? $activePolicy['title'] : $activePolicy->title;
                        $actCreated = is_array($activePolicy) ? $activePolicy['created_at'] : $activePolicy->created_at;
                        $actId = is_array($activePolicy) ? $activePolicy['id'] : $activePolicy->id;
                    ?>
                    <div class="row align-middle">
                        <div class="col-md-9">
                            <!-- 1. Title -->
                            <h3 style="margin: 0 0 8px 0; color: #222; font-weight: 600; font-size: 20px;">
                                {{ $actTitle }}
                            </h3>
                            
                            <div style="margin-top: 6px; font-size: 13px; color: #666;">
                                <!-- 2. Created Date -->
                                <span style="margin-right: 20px;">
                                    <strong>Created Date:</strong> {{ $actCreated }}
                                </span>
                                
                                <!-- 3. Version -->
                                <span>
                                    <strong>Version:</strong> <span class="label label-info" style="font-size: 12px; font-weight: normal; padding: 3px 8px;">{{ $actCode }}</span>
                                </span>
                            </div>
                        </div>
                        
                        <div class="col-md-3 text-right" style="padding-top: 6px;">
                            <button type="button" class="btn btn-default" data-toggle="modal" data-target="#viewPolicyModal{{ $actId }}" style="padding: 8px 18px; font-weight: 500;">
                                <i class="fa fa-eye"></i> View Policy
                            </button>
                        </div>
                    </div>
                @else
                    <div class="text-center text-muted" style="padding: 15px 0;">
                        No active policy selected.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>


<!-- ========================================== -->
<!-- MODAL 1: CREATE NEW POLICY VERSION MODAL   -->
<!-- ========================================== -->
<div class="modal fade" id="createPolicyModal" tabindex="-1" role="dialog" aria-labelledby="createPolicyModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form method="POST" action="">
                <input type="hidden" name="action" value="create_version">
                
                <div class="modal-header" style="background:#f5f5f5; border-bottom:1px solid #e5e5e5; color:#333;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="createPolicyModalLabel" style="color:#333; font-weight:600;">Create New Privacy Policy Version</h4>
                </div>
                
                <div class="modal-body" style="max-height: 75vh; overflow-y: auto;">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="version_code">Version Code <span class="text-danger">*</span>:</label>
                                <input type="text" id="version_code" name="version_code" class="form-control" value="{{ $next_version_code }}" placeholder="e.g. V1.1, V2.0" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="title">Policy Title <span class="text-danger">*</span>:</label>
                                <input type="text" id="title" name="title" class="form-control" placeholder="e.g. Guest Wi-Fi Privacy Policy & Data Terms" required>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <!-- Section 1 Content -->
                    <div class="form-group">
                        <label for="sec1_text">1. Personal Data We Collect <span class="text-danger">*</span>:</label>
                        <textarea id="sec1_text" name="sec1_text" class="form-control" rows="3" placeholder="Enter personal data collection terms..." required></textarea>
                    </div>

                    <!-- Section 2 Content -->
                    <div class="form-group">
                        <label for="sec2_text">2. Purpose of Data Processing <span class="text-danger">*</span>:</label>
                        <textarea id="sec2_text" name="sec2_text" class="form-control" rows="3" placeholder="Enter purpose of data processing..." required></textarea>
                    </div>

                    <!-- Section 3 Content -->
                    <div class="form-group">
                        <label for="sec3_text">3. Data Security & Confidentiality <span class="text-danger">*</span>:</label>
                        <textarea id="sec3_text" name="sec3_text" class="form-control" rows="3" placeholder="Enter data security and confidentiality safeguards..." required></textarea>
                    </div>

                    <!-- Section 4 Content -->
                    <div class="form-group">
                        <label for="sec4_text">4. User Rights & Consent Withdrawal <span class="text-danger">*</span>:</label>
                        <textarea id="sec4_text" name="sec4_text" class="form-control" rows="3" placeholder="Enter user rights and consent withdrawal instructions..." required></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save Policy Version</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODALS: VIEW POLICY CONTENT MODALS         -->
<!-- ========================================== -->
@if(count($versions) > 0)
    @foreach($versions as $ver)
        <div class="modal fade" id="viewPolicyModal{{ $ver->id }}" tabindex="-1" role="dialog" aria-labelledby="viewPolicyModalLabel{{ $ver->id }}">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header" style="background:#f5f5f5; border-bottom:1px solid #e5e5e5; color:#333;">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title" id="viewPolicyModalLabel{{ $ver->id }}" style="color:#333; font-weight:600; margin-bottom: 3px;">
                            Policy Preview: {{ $ver->version_code }} - {{ $ver->title }}
                        </h4>
                        <div class="text-muted" style="font-size: 12px; color: #888;">
                            Created Date: {{ $ver->created_at }}
                        </div>
                    </div>
                    <div class="modal-body" style="max-height: 70vh; overflow-y: auto; background:#fff; padding: 25px;">
                        <div class="policy-html-preview">
                            <?php echo $ver->content; ?>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endif

<script>
document.addEventListener("DOMContentLoaded", function() {
    // 1. Clean URL query string immediately so pressing Reload (F5) will NEVER show the alert again
    if (window.history.replaceState && (window.location.search.indexOf('created=') > -1 || window.location.search.indexOf('activated=') > -1)) {
        window.history.replaceState(null, '', window.location.pathname);
    }
    
    // 2. Auto-fade out notifications after 4 seconds
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert-dismissible');
        alerts.forEach(function(alert) {
            alert.style.transition = "opacity 0.6s ease";
            alert.style.opacity = "0";
            setTimeout(function() {
                alert.style.display = "none";
            }, 600);
        });
    }, 4000);
});
</script>

@endsection
