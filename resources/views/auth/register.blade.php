<x-layout title="Create account">
<form class="card mx-auto my-10 grid max-w-2xl gap-4 sm:grid-cols-2" method="post" action="{{ route('register.store') }}">@csrf
 <h1 class="text-2xl font-semibold sm:col-span-2">Create your account</h1>
 @foreach(['name'=>['Full name','text'],'email'=>['Email','email'],'phone'=>['Phone','tel'],'license_number'=>['License number','text'],'country'=>['Country','text'],'password'=>['Password','password'],'password_confirmation'=>['Confirm password','password']] as $n=>[$l,$t])
  <x-field :label="$l" :name="$n" :type="$t" required/>
 @endforeach
 <button class="btn btn-gold sm:col-span-2">Create account</button>
</form>
</x-layout>
