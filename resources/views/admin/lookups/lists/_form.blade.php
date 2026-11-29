<label for="name">Name</label>
<input id="name" type="text" name="name" value="{{ old('name', $list->name) }}" required maxlength="255">

<label for="key">Key</label>
<input id="key" type="text" name="key" value="{{ old('key', $list->key) }}" required maxlength="64" pattern="[a-z][a-z0-9_]*" placeholder="e.g. temperament">
<p class="hint">Lowercase letters, digits and underscores. Used when linking the list to custom fields.</p>

<label for="description">Description</label>
<input id="description" type="text" name="description" value="{{ old('description', $list->description) }}" maxlength="500">

<label class="check" for="active">
    <input id="active" name="active" type="checkbox" value="1" @checked(old('active', $list->active ?? true))>
    Active (retire to hide the list from new links)
</label>