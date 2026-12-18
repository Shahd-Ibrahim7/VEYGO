<x-layout title="Contact">
<form class="card mx-auto my-10 max-w-lg space-y-4" data-demo="Message sent (demo)">@csrf
 <h1 class="text-2xl font-semibold">Contact us</h1>
 <x-field label="Name" name="name" required/><x-field label="Email" name="email" type="email" required/>
 <label class="block text-sm text-ink/70">Message<textarea name="message" rows="4" class="field" required></textarea></label>
 <button class="btn btn-gold w-full">Send message</button>
</form>
</x-layout>
