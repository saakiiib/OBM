<label>Name<input name="name" required maxlength="150" value="{{ $u?->name }}"></label>
<label>Email<input name="email" type="email" required maxlength="254" value="{{ $u?->email }}" @readonly($u?->id===auth()->id())></label>
<label>Role<select name="admin_role">@foreach($roles as $key=>$label)<option value="{{ $key }}" @selected(($u?->admin_role??'media_editor')===$key)>{{ $label }}</option>@endforeach</select></label>
<label class="check"><input type="checkbox" name="admin_active" value="1" @checked($u?->admin_active??true)> Active access</label>
@if($u?->id!==auth()->id())
<label>{{ $u?'New password (leave blank to keep)':'Initial password' }}<input name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" @required(!$u)></label><label>Confirm password<input name="password_confirmation" type="password" autocomplete="new-password" @required(!$u)></label>
@else<p>Use My account to change your password. You cannot disable or demote yourself.</p>@endif
<button>Save administrator</button>
