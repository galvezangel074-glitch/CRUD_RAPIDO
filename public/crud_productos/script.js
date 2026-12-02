// script.js - Captura eventos, arma FormData, llama a registrar.php con fetch
// y muestra el resultado con SweetAlert2 + alerta Bootstrap.

const form = document.getElementById('formProducto');
const formBuscar = document.getElementById('formBuscar');
const campos = ['Codigo', 'Producto', 'Precio', 'Cantidad'];

/** Alerta Bootstrap dismissible. tipo: success | danger | warning | info */
function mostrarAlerta(mensaje, tipo) {
    const alerta = document.getElementById('alertaBootstrap');
    alerta.className = `alert alert-${tipo} alert-dismissible fade show`;
    document.getElementById('alertaTexto').textContent = mensaje;
}

function limpiarErrores() {
    campos.forEach(c => {
        document.getElementById(c).classList.remove('is-invalid');
        document.getElementById('err-' + c).textContent = '';
    });
}

/** Pinta los errores devueltos por el servidor (o por el cliente) debajo de cada input. */
function mostrarErrores(errors) {
    Object.entries(errors || {}).forEach(([campo, msg]) => {
        const input = document.getElementById(campo);
        const div = document.getElementById('err-' + campo);
        if (input && div) {
            input.classList.add('is-invalid');
            div.textContent = msg;
        }
    });
}

/** Validación del lado del cliente. Retorna objeto de errores (vacío = válido). */
function validarCliente(accion) {
    const errores = {};
    const v = id => document.getElementById(id).value.trim();
    const min = accion === 'Guardar' ? 1 : 0;

    if (!v('Codigo')) errores.Codigo = 'El código es obligatorio.';
    if (!v('Producto')) errores.Producto = 'El producto es obligatorio.';
    if (v('Precio') === '' || isNaN(v('Precio')) || Number(v('Precio')) < 0)
        errores.Precio = 'Ingrese un precio válido (>= 0).';
    if (v('Cantidad') === '' || !Number.isInteger(Number(v('Cantidad'))) || Number(v('Cantidad')) < min)
        errores.Cantidad = `La cantidad debe ser un entero >= ${min}.`;
    return errores;
}

/** Envía un FormData a registrar.php y devuelve el JSON. Maneja errores HTTP y de red. */
async function enviar(formData) {
    const response = await fetch('registrar.php', { method: 'POST', body: formData });
    if (!response.ok) throw new Error('Respuesta de red no válida (' + response.status + ')');
    return await response.json();
}

/** Configura el formulario según la acción (Guardar / Modificar) usando switch. */
function configurarModo(accion) {
    const titulo = document.getElementById('tituloForm');
    const boton = document.getElementById('btnGuardar');
    const cant = document.getElementById('Cantidad');
    const cancelar = document.getElementById('btnCancelar');
    document.getElementById('Accion').value = accion;

    switch (accion) {
        case 'Modificar':
            titulo.textContent = 'Editar producto';
            boton.textContent = 'Actualizar';
            boton.className = 'btn btn-warning';
            cant.min = 0;                 // un producto agotado puede seguir editándose
            cancelar.classList.remove('d-none');
            break;
        case 'Guardar':
        default:
            titulo.textContent = 'Registrar producto';
            boton.textContent = 'Registrar';
            boton.className = 'btn btn-success';
            cant.min = 1;                 // un producto nuevo debe nacer con existencia
            cancelar.classList.add('d-none');
            break;
    }
}

function resetFormulario() {
    form.reset();
    document.getElementById('id').value = '';
    limpiarErrores();
    configurarModo('Guardar');
}

/** Carga la tabla (equivale a ListarProductos del enunciado). También sirve para Buscar. */
async function ListarProductos(termino = '') {
    const fd = new FormData();
    fd.append('Accion', 'Buscar');
    fd.append('Termino', termino);
    try {
        const r = await enviar(fd);
        const tbody = document.getElementById('tablaProductos');
        tbody.innerHTML = '';
        if (!r.success) throw new Error(r.message);
        if (r.data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">Sin resultados</td></tr>';
            return;
        }
        r.data.forEach(p => {
            const tr = document.createElement('tr');
            [p.id, p.codigo, p.producto, Number(p.precio).toFixed(2), p.cantidad].forEach(valor => {
                const td = document.createElement('td');
                td.textContent = valor;      // textContent evita XSS
                tr.appendChild(td);
            });
            const td = document.createElement('td');
            const btn = document.createElement('button');
            btn.className = 'btn btn-sm btn-warning';
            btn.textContent = 'Editar';
            btn.addEventListener('click', () => cargarParaEditar(p));
            td.appendChild(btn);
            tr.appendChild(td);
            tbody.appendChild(tr);
        });
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Error', text: e.message });
    }
}

function cargarParaEditar(p) {
    limpiarErrores();
    document.getElementById('id').value = p.id;
    document.getElementById('Codigo').value = p.codigo;
    document.getElementById('Producto').value = p.producto;
    document.getElementById('Precio').value = p.precio;
    document.getElementById('Cantidad').value = p.cantidad;
    configurarModo('Modificar');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// Guardar / Modificar
form.addEventListener('submit', async (e) => {
    e.preventDefault();
    limpiarErrores();
    const accion = document.getElementById('Accion').value;

    const erroresCliente = validarCliente(accion);
    if (Object.keys(erroresCliente).length) {
        mostrarErrores(erroresCliente);
        Swal.fire({ icon: 'warning', title: 'Datos incompletos', text: 'Corrija los campos marcados.' });
        return;
    }

    try {
        const data = await enviar(new FormData(form));
        // Resultado según la acción devuelta por el servidor
        switch (data.accion) {
            case 'Guardar':
            case 'Modificar':
                if (data.success) {
                    await Swal.fire({ icon: 'success', title: 'Éxito', text: data.message });
                    mostrarAlerta(data.message, 'success');
                    resetFormulario();
                    ListarProductos(document.getElementById('Termino').value.trim());
                } else {
                    mostrarErrores(data.errors);
                    mostrarAlerta(data.message, 'danger');
                    Swal.fire({ icon: 'error', title: 'Error', text: data.message });
                }
                break;
            default:
                Swal.fire({ icon: 'error', title: 'Error', text: data.message });
        }
    } catch (err) {
        mostrarAlerta('No se pudo completar la solicitud.', 'danger');
        Swal.fire({ icon: 'error', title: 'Error de comunicación', text: err.message });
    }
});

// Buscar
formBuscar.addEventListener('submit', (e) => {
    e.preventDefault();
    ListarProductos(document.getElementById('Termino').value.trim());
});

document.getElementById('btnLimpiar').addEventListener('click', () => {
    document.getElementById('Termino').value = '';
    ListarProductos();
});

document.getElementById('btnCancelar').addEventListener('click', resetFormulario);

// Carga inicial
configurarModo('Guardar');
ListarProductos();
