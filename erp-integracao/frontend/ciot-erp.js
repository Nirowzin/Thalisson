let payloadAtual = null;
let retornoAtual = null;

const apiBaseUrlInput = document.querySelector('#apiBaseUrl');
const apiTokenInput = document.querySelector('#apiToken');
const xmlFileInput = document.querySelector('#xmlFile');
const payloadBox = document.querySelector('#payloadBox');
const resultBox = document.querySelector('#resultBox');
const printArea = document.querySelector('#printArea');

document.querySelector('#loadXmlButton').addEventListener('click', carregarXml);
document.querySelector('#emitButton').addEventListener('click', emitirCiot);
document.querySelector('#closeButton').addEventListener('click', encerrarCiot);
document.querySelector('#printButton').addEventListener('click', imprimirCiot);

async function carregarXml() {
  if (!xmlFileInput.files.length) {
    alert('Selecione um XML MDF-e ou CT-e.');
    return;
  }

  const xmlText = await xmlFileInput.files[0].text();
  const xml = new DOMParser().parseFromString(xmlText, 'application/xml');

  if (xml.querySelector('parsererror')) {
    alert('XML invalido.');
    return;
  }

  payloadAtual = extrairMdfe(xml) || extrairCte(xml);

  if (!payloadAtual) {
    alert('Nao foi possivel identificar MDF-e ou CT-e no XML.');
    return;
  }

  payloadBox.value = JSON.stringify(payloadAtual, null, 2);
}

async function emitirCiot() {
  const payload = lerPayloadDaTela();
  if (!payload) return;

  const retorno = await chamarApi('/emitir-ciot', payload);
  retornoAtual = retorno;
  resultBox.textContent = JSON.stringify(retorno, null, 2);

  if (retorno.sucesso) {
    // Aqui o ERP deve salvar no banco: payload, retorno, ciot, protocolo e data_emissao.
    alert('CIOT emitido: ' + retorno.ciot);
  } else {
    alert(retorno.mensagem);
  }
}

async function encerrarCiot() {
  if (!retornoAtual || !retornoAtual.ciot) {
    alert('Emita ou carregue uma operacao com CIOT antes de encerrar.');
    return;
  }

  const payload = lerPayloadDaTela() || {};
  const encerramento = {
    ciot: retornoAtual.ciot,
    protocolo: retornoAtual.protocolo,
    data_encerramento: new Date().toISOString(),
    motivo: 'ENTREGA_CONCLUIDA',
    observacao: 'Encerramento solicitado pelo ERP.',
    cidade_encerramento: payload.destino || null,
    mdfe: payload.mdfe || null,
    cte: payload.cte || null,
    referencia_externa: payload.referencia_externa || null
  };

  const retorno = await chamarApi('/encerrar-ciot', encerramento);
  retornoAtual = retorno;
  resultBox.textContent = JSON.stringify(retorno, null, 2);

  if (retorno.sucesso) {
    // Aqui o ERP deve salvar no banco: payload_encerramento, retorno_encerramento e data_encerramento.
    alert('CIOT encerrado: ' + retorno.ciot);
  } else {
    alert(retorno.mensagem);
  }
}

function imprimirCiot() {
  if (!retornoAtual) {
    alert('Nao existe retorno para imprimir.');
    return;
  }

  const payload = lerPayloadDaTela() || {};
  const html = montarHtmlImpressao(payload, retornoAtual);

  printArea.innerHTML = html;

  const janela = window.open('', '_blank');
  janela.document.write('<!doctype html><html><head><title>CIOT</title><style>body{font-family:Arial,sans-serif} table{width:100%;border-collapse:collapse}td{border:1px solid #ccc;padding:8px}</style></head><body>' + html + '</body></html>');
  janela.document.close();
  janela.print();
}

async function chamarApi(endpoint, payload) {
  const apiBaseUrl = apiBaseUrlInput.value.replace(/\/$/, '');
  const token = apiTokenInput.value.trim();

  const response = await fetch(apiBaseUrl + endpoint, {
    method: 'POST',
    headers: {
      Authorization: 'Bearer ' + token,
      'Content-Type': 'application/json',
      Accept: 'application/json'
    },
    body: JSON.stringify(payload)
  });

  return await response.json();
}

function lerPayloadDaTela() {
  try {
    return JSON.parse(payloadBox.value);
  } catch (error) {
    alert('JSON invalido na tela.');
    return null;
  }
}

function extrairMdfe(xml) {
  const infMDFe = xml.querySelector('infMDFe');
  if (!infMDFe) return null;

  const mdfeId = infMDFe.getAttribute('Id') || '';
  const mdfeChave = somenteNumeros(mdfeId);
  const cteChave = texto(xml, 'infCTe > chCTe');

  return {
    cpf_motorista: texto(xml, 'condutor > CPF'),
    nome_motorista: texto(xml, 'condutor > xNome'),
    placa_veiculo: texto(xml, 'veicTracao > placa'),
    rntrc: texto(xml, 'infANTT > RNTRC'),
    valor_frete: Number(texto(xml, 'infPag > vContrato') || 0),
    origem: {
      cidade: texto(xml, 'infMunCarrega > xMunCarrega'),
      uf: texto(xml, 'ide > UFIni')
    },
    destino: {
      cidade: texto(xml, 'infMunDescarga > xMunDescarga'),
      uf: texto(xml, 'ide > UFFim')
    },
    mdfe: {
      chave: mdfeChave,
      numero: texto(xml, 'ide > nMDF'),
      serie: texto(xml, 'ide > serie'),
      data_emissao: texto(xml, 'ide > dhEmi'),
      emitente_cnpj: texto(xml, 'emit > CNPJ'),
      emitente_nome: texto(xml, 'emit > xNome')
    },
    cte: {
      chave: cteChave || null
    },
    referencia_externa: mdfeChave ? 'MDFE-' + mdfeChave : null
  };
}

function extrairCte(xml) {
  const infCte = xml.querySelector('infCte, infCTe');
  if (!infCte) return null;

  const cteId = infCte.getAttribute('Id') || '';
  const cteChave = somenteNumeros(cteId);

  return {
    cpf_motorista: '',
    nome_motorista: '',
    placa_veiculo: '',
    rntrc: '',
    valor_frete: Number(texto(xml, 'vTPrest') || texto(xml, 'vRec') || 0),
    origem: {
      cidade: texto(xml, 'enderReme > xMun') || texto(xml, 'enderEmit > xMun'),
      uf: texto(xml, 'enderReme > UF') || texto(xml, 'enderEmit > UF')
    },
    destino: {
      cidade: texto(xml, 'enderDest > xMun'),
      uf: texto(xml, 'enderDest > UF')
    },
    mdfe: null,
    cte: {
      chave: cteChave,
      numero: texto(xml, 'ide > nCT'),
      serie: texto(xml, 'ide > serie'),
      data_emissao: texto(xml, 'ide > dhEmi')
    },
    referencia_externa: cteChave ? 'CTE-' + cteChave : null
  };
}

function montarHtmlImpressao(payload, retorno) {
  return `
    <h1>Comprovante CIOT</h1>
    <table>
      <tr><td>Status</td><td>${retorno.sucesso ? 'SUCESSO' : 'FALHA'}</td></tr>
      <tr><td>Mensagem</td><td>${retorno.mensagem || ''}</td></tr>
      <tr><td>CIOT</td><td>${retorno.ciot || ''}</td></tr>
      <tr><td>Protocolo</td><td>${retorno.protocolo || ''}</td></tr>
      <tr><td>Data emissao</td><td>${retorno.data_emissao || ''}</td></tr>
      <tr><td>Data encerramento</td><td>${retorno.data_encerramento || ''}</td></tr>
      <tr><td>Motorista</td><td>${payload.nome_motorista || ''}</td></tr>
      <tr><td>CPF</td><td>${payload.cpf_motorista || ''}</td></tr>
      <tr><td>Placa</td><td>${payload.placa_veiculo || ''}</td></tr>
      <tr><td>RNTRC</td><td>${payload.rntrc || ''}</td></tr>
      <tr><td>Origem</td><td>${payload.origem?.cidade || ''}/${payload.origem?.uf || ''}</td></tr>
      <tr><td>Destino</td><td>${payload.destino?.cidade || ''}/${payload.destino?.uf || ''}</td></tr>
      <tr><td>Valor frete</td><td>${payload.valor_frete || ''}</td></tr>
      <tr><td>MDF-e</td><td>${payload.mdfe?.chave || ''}</td></tr>
      <tr><td>CT-e</td><td>${payload.cte?.chave || ''}</td></tr>
    </table>
  `;
}

function texto(xml, selector) {
  return xml.querySelector(selector)?.textContent?.trim() || '';
}

function somenteNumeros(value) {
  return String(value || '').replace(/\D+/g, '');
}
