// Calendário do menu lateral (perfil) — mês atual, com destaque de
// fins de semana e feriados nacionais. Usado por todas as páginas
// que possuem <div id="calendario"> dentro do menu de perfil.
(function () {
  'use strict';

  function calcularPascoa(ano) {
    // Algoritmo de Meeus/Jones/Butcher (calendário gregoriano)
    const a = ano % 19;
    const b = Math.floor(ano / 100);
    const c = ano % 100;
    const d = Math.floor(b / 4);
    const e = b % 4;
    const f = Math.floor((b + 8) / 25);
    const g = Math.floor((b - f + 1) / 3);
    const h = (19 * a + b - d - g + 15) % 30;
    const i = Math.floor(c / 4);
    const k = c % 4;
    const l = (32 + 2 * e + 2 * i - h - k) % 7;
    const m = Math.floor((a + 11 * h + 22 * l) / 451);
    const mes = Math.floor((h + l - 7 * m + 114) / 31); // 3 = março, 4 = abril
    const dia = ((h + l - 7 * m + 114) % 31) + 1;
    return new Date(ano, mes - 1, dia);
  }

  function addDias(data, dias) {
    const d = new Date(data);
    d.setDate(d.getDate() + dias);
    return d;
  }

  function chaveData(data) {
    return data.getFullYear() + '-' + String(data.getMonth() + 1).padStart(2, '0') + '-' + String(data.getDate()).padStart(2, '0');
  }

  function feriadosDoAno(ano) {
    const pascoa = calcularPascoa(ano);
    const feriados = {};
    const add = (data, nome) => { feriados[chaveData(data)] = nome; };

    add(new Date(ano, 0, 1), 'Confraternização Universal');
    add(addDias(pascoa, -48), 'Carnaval');
    add(addDias(pascoa, -47), 'Carnaval');
    add(addDias(pascoa, -2), 'Sexta-feira Santa');
    add(new Date(ano, 3, 21), 'Tiradentes');
    add(new Date(ano, 4, 1), 'Dia do Trabalho');
    add(addDias(pascoa, 60), 'Corpus Christi');
    add(new Date(ano, 8, 7), 'Independência do Brasil');
    add(new Date(ano, 9, 12), 'Nossa Senhora Aparecida');
    add(new Date(ano, 10, 2), 'Finados');
    add(new Date(ano, 10, 15), 'Proclamação da República');
    add(new Date(ano, 10, 20), 'Consciência Negra');
    add(new Date(ano, 11, 25), 'Natal');

    return feriados;
  }

  function injetarEstilo() {
    if (document.getElementById('calendario-sidebar-css')) return;
    const style = document.createElement('style');
    style.id = 'calendario-sidebar-css';
    style.textContent = `
.menu-perfil .calendario{width:100%;margin:12px 0 4px;background:#f8f9fb;padding:16px 14px;border-radius:16px;box-sizing:border-box}
.menu-perfil .calendario h3{margin:0 0 12px;text-align:center;font-size:15px;color:var(--azul,#1a3a7c);text-transform:capitalize;letter-spacing:.2px}
.menu-perfil .calendario table{width:100%;min-width:0;max-width:100%;border-collapse:separate;border-spacing:2px;table-layout:fixed}
.menu-perfil .calendario th{padding:4px 0;min-width:0;font-size:11px;font-weight:600;color:#9aa5b1;text-transform:uppercase}
.menu-perfil .calendario th.fds{color:#c0533a}
.menu-perfil .calendario td{position:relative;padding:0;min-width:0;height:30px;text-align:center;vertical-align:middle;font-size:13px;color:#3a4552;border-radius:8px;transition:background .15s;box-sizing:border-box}
.menu-perfil .calendario td:empty{background:none}
.menu-perfil .calendario td:not(:empty):hover{background:#eef0f5;cursor:default}
.menu-perfil .calendario td.fds{color:#c0533a;background:#fdf1ee}
.menu-perfil .calendario td.feriado{color:#b8321f;background:#fbe3df;font-weight:700;cursor:help}
.menu-perfil .calendario td.feriado:hover{background:#f7d1cb}
.menu-perfil .calendario td.hoje{background:var(--azul,#1a3a7c)!important;color:#fff!important;font-weight:700;box-shadow:0 2px 6px rgba(26,58,124,.4)}
.menu-perfil .calendario td.hoje.feriado,.menu-perfil .calendario td.hoje.fds{box-shadow:0 0 0 2px #e2542f,0 2px 6px rgba(26,58,124,.4)}
.menu-perfil .calendario .legenda{display:flex;justify-content:center;gap:14px;margin-top:12px;font-size:11px;color:#7d8894;flex-wrap:wrap}
.menu-perfil .calendario .legenda span{display:inline-flex;align-items:center;gap:5px}
.menu-perfil .calendario .legenda i{width:9px;height:9px;border-radius:3px;display:inline-block}
.menu-perfil .calendario .legenda .pt-fds{background:#f3b7a8}
.menu-perfil .calendario .legenda .pt-fer{background:#d9503a}
    `;
    document.head.appendChild(style);
  }

  function gerarCalendario() {
    const calEl = document.getElementById('calendario');
    if (!calEl) return;

    injetarEstilo();

    const hoje = new Date();
    const ano = hoje.getFullYear();
    const mes = hoje.getMonth();
    const diaAtual = hoje.getDate();

    const primeiroDia = new Date(ano, mes, 1).getDay();
    const ultimoDia = new Date(ano, mes + 1, 0).getDate();
    const nomesMeses = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
    const diasSemana = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
    const feriados = feriadosDoAno(ano);

    let html = '<h3>' + nomesMeses[mes] + ' de ' + ano + '</h3><table><thead><tr>';
    diasSemana.forEach((d, idx) => {
      const cls = (idx === 0 || idx === 6) ? ' class="fds"' : '';
      html += '<th' + cls + '>' + d + '</th>';
    });
    html += '</tr></thead><tbody><tr>';

    for (let i = 0; i < primeiroDia; i++) html += '<td></td>';

    for (let dia = 1; dia <= ultimoDia; dia++) {
      const posicao = (primeiroDia + dia - 1) % 7;
      if (posicao === 0 && dia > 1) html += '</tr><tr>';

      const nomeFeriado = feriados[chaveData(new Date(ano, mes, dia))];
      const ehFds = posicao === 0 || posicao === 6;
      const ehHoje = dia === diaAtual;

      const classes = [];
      if (nomeFeriado) classes.push('feriado');
      else if (ehFds) classes.push('fds');
      if (ehHoje) classes.push('hoje');

      const titulo = nomeFeriado ? (' title="' + nomeFeriado + '"') : '';
      html += '<td class="' + classes.join(' ') + '"' + titulo + '>' + dia + '</td>';
    }
    html += '</tr></tbody></table>';
    html += '<div class="legenda"><span><i class="pt-fds"></i>Fim de semana</span><span><i class="pt-fer"></i>Feriado</span></div>';

    calEl.innerHTML = html;
  }

  window.gerarCalendario = gerarCalendario;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', gerarCalendario);
  } else {
    gerarCalendario();
  }
})();
