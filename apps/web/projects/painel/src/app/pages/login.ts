import { Component } from '@angular/core';

@Component({
  selector: 'pnl-login',
  template: `
    <main>
      <h1>Entrar</h1>
      <form>
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" autocomplete="username" required />
      </form>
    </main>
  `,
})
export class LoginPage {}
