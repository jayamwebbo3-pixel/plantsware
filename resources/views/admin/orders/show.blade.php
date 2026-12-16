@extends('admin.layout')

@section('title', 'Order #' . $order->order_number)

@section('content')
<div class="mb-4">
    <a href="{{ route('admin.orders.index') }}" class="text-decoration-none text-muted">← Back to Orders</a>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between">
                <h4>Order #{{ $order->order_number }}</h4>
                <span class="badge {{ $order->getStatusBadgeClass() }} fs-6">{{ ucfirst($order->status) }}</span>
            </div>
            <div class="card-body">
                <h5>Ordered Items</h5>
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Price</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                        <tr>
                            <td style="vertical-align: middle;">
                                <div class="d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px; background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 4px; overflow: hidden; margin-right: 10px; vertical-align: middle;">
                                    @if($item->combo_pack_id && $item->comboPack && !$item->comboPack->is_combo_only)
                                    @php
                                    $imgData = is_string($item->comboPack->image) ? json_decode($item->comboPack->image, true) : $item->comboPack->image;
                                    @endphp
                                    @if(is_array($imgData) && count($imgData) >= 2)
                                    <div class="d-flex align-items-center justify-content-center w-100 h-100 p-1">
                                        <img src="{{ asset('storage/' . $imgData[0]) }}" alt="" style="width: 40%; height: auto; object-fit: contain;">
                                        <span style="font-size: 10px; font-weight: bold; color: #72a420; margin: 0 1px;">+</span>
                                        <img src="{{ asset('storage/' . $imgData[1]) }}" alt="" style="width: 40%; height: auto; object-fit: contain;">
                                    </div>
                                    @else
                                    <img src="{{ asset('storage/' . ($imgData[0] ?? $item->product_image)) }}" style="width:100%; height:100%; object-fit:cover;">
                                    @endif
                                    @elseif($item->product_image)
                                    @php
                                        $img = $item->product_image;
                                        $imgData = is_string($img) ? json_decode($img, true) : $img;
                                        $firstImg = is_array($imgData) ? $imgData[0] : $img;
                                    @endphp
                                    @if($firstImg && Illuminate\Support\Facades\Storage::disk('public')->exists($firstImg))
                                    <img src="{{ asset('storage/' . $firstImg) }}" style="width:100%; height:100%; object-fit:cover;">
                                    @elseif($item->product && $item->product->image && Illuminate\Support\Facades\Storage::disk('public')->exists($item->product->image))
                                    <img src="{{ asset('storage/' . $item->product->image) }}" style="width:100%; height:100%; object-fit:cover;">
                                    @else
                                    <img src="{{ asset('assets/images/product/product1.jpg') }}" style="width:100%; height:100%; object-fit:cover;">
                                    @endif
                                    @endif
                                </div>
                                @php 
                                    $options = is_string($item->options) && is_array(json_decode($item->options, true)) ? json_decode($item->options, true) : $item->options; 
                                    $sizeParam = is_array($options) ? ($options['size'] ?? null) : (is_string($options) ? $options : null);
                                @endphp

                                @if($item->product && !$item->combo_pack_id)
                                    <a href="{{ route('product.show', ['slug' => $item->product->slug, 'size' => $sizeParam]) }}" target="_blank" class="text-decoration-none fw-bold" style="color: #72a420;">
                                        {{ $item->product_name }}
                                    </a>
                                @else
                                    {{ $item->product_name }}
                                @endif

                                @if($item->custom_combo_id)
                                    <br><span class="badge bg-danger" style="font-size: 0.6rem; padding: 3px 6px;">BUILD A COMBO</span>
                                @endif

                                @if($sizeParam)
                                    <br><small class="text-muted">Size: {{ $sizeParam }}</small>
                                @endif

                                @if($item->combo_pack_id)
                                <span class="badge bg-danger ms-1">COMBO</span>
                                @endif
                            </td>
                            <td>{{ $item->quantity }}</td>
                            <td>₹{{ number_format($item->price, 2) }}</td>
                            <td>₹{{ number_format($item->total, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="text-end">
                    <h5>Subtotal: ₹{{ number_format($order->subtotal, 2) }}</h5>
                    <h5>Shipping: ₹{{ number_format($order->shipping, 2) }}</h5>
                    @if($order->igst > 0)
                    <h5>IGST: ₹{{ number_format($order->igst, 2) }}</h5>
                    @elseif($order->cgst > 0 || $order->sgst > 0)
                    <h5>CGST: ₹{{ number_format($order->cgst, 2) }}</h5>
                    <h5>SGST: ₹{{ number_format($order->sgst, 2) }}</h5>
                    @else
                    <h5>Tax: ₹{{ number_format($order->tax, 2) }}</h5>
                    @endif
                    <h4>Total: ₹{{ number_format($order->total, 2) }}</h4>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5>Update Status</h5>
            </div>
            <div class="card-body">
                @if (in_array($order->status, ['cancelled', 'returned']))
                <div class="alert alert-secondary border-0 mb-0 text-center">
                    This order is <strong>{{ ucfirst($order->status) }}</strong>. It is read-only.
                    @if($order->status === 'cancelled')
                        <hr class="my-2">
                        <div class="text-left mt-2">
                            <small><strong>Reason for cancellation:</strong> {{ $order->cancel_reason ?: 'Not provided' }}</small>
                        </div>
                    @endif
                </div>
                @if($order->status === 'returned' && $order->return_reason)
                <div class="alert alert-warning border-0 mt-3 mb-2">
                    <strong>Return Reason:</strong><br>
                    <small>{{ $order->return_reason }}</small>
                    @if(!empty($order->returned_items))
                        <hr class="my-2 border-secondary">
                        <strong>Returned Items:</strong>
                        <ul class="mb-0 ps-3 small">
                            @foreach((is_string($order->returned_items) ? json_decode($order->returned_items, true) : $order->returned_items) as $item)
                                <li>
                                    {{ is_array($item) ? ($item['name'] . ' (Qty: ' . $item['quantity'] . ') - ₹' . number_format($item['total'], 2)) : $item }}
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                @endif
                @if($order->status === 'returned' && $order->return_images && count($order->return_images) > 0)
                    <div class="mb-3 mt-3">
                        <p class="small fw-bold mb-1">Return Images:</p>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($order->return_images as $image)
                                <a href="javascript:void(0)" onclick="Swal.fire({imageUrl: '{{ asset('storage/' . $image) }}', imageAlt: 'Return Image', width: 'auto', showCloseButton: true, showConfirmButton: false, customClass: { image: 'img-fluid' }, didOpen: () => { document.querySelector('.swal2-image').style.maxHeight = '70vh'; document.querySelector('.swal2-image').style.objectFit = 'contain'; }})">
                                    <img src="{{ asset('storage/' . $image) }}" style="width: 80px; height: 80px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd; cursor: pointer;">
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
                @elseif (in_array($order->status, ['completed']))
                <div class="alert alert-success border-0 mb-0 text-center">
                    This order is <strong>Completed</strong> and the return window is closed.
                </div>
                @elseif ($order->status === 'return_rejected')
                <div class="alert alert-danger border-0 mb-2 text-center">
                    Return request was <strong>Rejected</strong>. Reason: {{ $order->return_rejection_reason ?? 'Admin rejection' }}
                </div>
                @if($order->return_reason)
                <div class="alert alert-warning border-0 mb-2">
                    <strong>Return Reason:</strong><br>
                    <small>{{ $order->return_reason }}</small>
                    @if(!empty($order->returned_items))
                        <hr class="my-2 border-secondary">
                        <strong>Returned Items:</strong>
                        <ul class="mb-0 ps-3 small">
                            @foreach((is_string($order->returned_items) ? json_decode($order->returned_items, true) : $order->returned_items) as $item)
                                <li>
                                    {{ is_array($item) ? ($item['name'] . ' (Qty: ' . $item['quantity'] . ') - ₹' . number_format($item['total'], 2)) : $item }}
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                @endif
                @if($order->return_images && count($order->return_images) > 0)
                    <div class="mb-3">
                        <p class="small fw-bold mb-1">Return Images:</p>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($order->return_images as $image)
                                <a href="javascript:void(0)" onclick="Swal.fire({imageUrl: '{{ asset('storage/' . $image) }}', imageAlt: 'Return Image', width: 'auto', showCloseButton: true, showConfirmButton: false, customClass: { image: 'img-fluid' }, didOpen: () => { document.querySelector('.swal2-image').style.maxHeight = '70vh'; document.querySelector('.swal2-image').style.objectFit = 'contain'; }})">
                                    <img src="{{ asset('storage/' . $image) }}" style="width: 80px; height: 80px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd; cursor: pointer;">
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
                @elseif ($order->status === 'delivered')
                <div class="alert alert-success border-0 mb-3 text-center">
                    This order has been <strong>Delivered</strong>.
                </div>
                <!-- Admin cannot initiate return, only user can request a return -->
                {{--
                @elseif ($order->status === 'return_requested')
                <div class="alert alert-warning border-0 mb-2 text-center">
                    <strong>Return Requested</strong>
                </div>
                <div class="alert alert-warning border-0 mb-2">
                    <strong>Return Reason:</strong><br>
                    <small>{{ $order->return_reason ?? 'User requested a return' }}</small>
                    @if(!empty($order->returned_items))
                        <hr class="my-2 border-secondary">
                        <strong>Items to Return:</strong>
                        <ul class="mb-0 ps-3 small">
                            @foreach((is_string($order->returned_items) ? json_decode($order->returned_items, true) : $order->returned_items) as $item)
                                <li>
                                    {{ is_array($item) ? ($item['name'] . ' (Qty: ' . $item['quantity'] . ') - ₹' . number_format($item['total'], 2)) : $item }}
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                @if($order->return_images && count($order->return_images) > 0)
                    <div class="mb-3">
                        <p class="small fw-bold mb-1">Return Images:</p>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($order->return_images as $image)
                                <a href="javascript:void(0)" onclick="Swal.fire({imageUrl: '{{ asset('storage/' . $image) }}', imageAlt: 'Return Image', width: 'auto', showCloseButton: true, showConfirmButton: false, customClass: { image: 'img-fluid' }, didOpen: () => { document.querySelector('.swal2-image').style.maxHeight = '70vh'; document.querySelector('.swal2-image').style.objectFit = 'contain'; }})">
                                    <img src="{{ asset('storage/' . $image) }}" style="width: 80px; height: 80px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd; cursor: pointer;">
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="mb-3">
                    <form action="{{ route('admin.orders.updateStatus', $order) }}" method="POST" class="mb-2">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="returned">
                        <button type="submit" class="btn btn-success w-100" onclick="return confirm('Approve the return and mark as Returned?')">Approve Return</button>
                    </form>

                    <form action="{{ route('admin.orders.updateStatus', $order) }}" method="POST">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="return_rejected">
                        <div class="input-group">
                            <input type="text" name="return_rejection_reason" class="form-control" placeholder="Rejection reason" required>
                            <button type="submit" class="btn btn-danger" onclick="return confirm('Reject this return request?')">Reject Return</button>
                        </div>
                    </form>
                </div>
                --}}
                @else
                <form action="{{ route('admin.orders.updateStatus', $order) }}" method="POST">
                    @csrf @method('PATCH')

                    @if ($order->status === 'confirmed' || $order->status === 'pending')
                    <button type="submit" name="status" value="processing" class="btn btn-success w-100 mb-2">Accept Order (Processing)</button>
                    @elseif ($order->status === 'processing')
                    <div class="border rounded p-3 mb-3 bg-light text-start">
                        <h6 class="fw-bold mb-3">Shipment Method</h6>
                        
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="shipment_method" id="method_manual" value="manual" checked onchange="toggleShipmentFields()">
                            <label class="form-check-label" for="method_manual">
                                Manual (Enter Tracking Manually)
                            </label>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="radio" name="shipment_method" id="method_shiprocket" value="shiprocket" onchange="toggleShipmentFields()">
                            <label class="form-check-label" for="method_shiprocket">
                                Shiprocket API (Auto-Generate AWB)
                            </label>
                        </div>
                        
                        <div id="manual_shipment_fields">
                            <div class="mb-2">
                                <label for="tracking_number" class="form-label small fw-bold">Tracking ID / Number <span class="text-danger">*</span></label>
                                <input type="text" name="tracking_number" id="tracking_number" class="form-control form-control-sm" placeholder="Enter tracking ID">
                            </div>
                            <div class="mb-3">
                                <label for="tracking_link" class="form-label small fw-bold">Tracking Link (Optional)</label>
                                <input type="url" name="tracking_link" id="tracking_link" class="form-control form-control-sm" placeholder="Enter tracking URL">
                            </div>
                        </div>
                        
                        <button type="submit" name="status" value="shipped" id="shipSubmitBtn" class="btn btn-primary w-100" onclick="return validateManualShipment()">
                            Ship Order (Manual)
                        </button>
                    </div>

                    <script>
                        function toggleShipmentFields() {
                            const method = document.querySelector('input[name="shipment_method"]:checked').value;
                            const manualFields = document.getElementById('manual_shipment_fields');
                            const submitBtn = document.getElementById('shipSubmitBtn');
                            
                            if (method === 'shiprocket') {
                                manualFields.style.display = 'none';
                                submitBtn.innerText = 'Create Shiprocket Shipment';
                                submitBtn.classList.replace('btn-primary', 'btn-warning');
                            } else {
                                manualFields.style.display = 'block';
                                submitBtn.innerText = 'Ship Order (Manual)';
                                submitBtn.classList.replace('btn-warning', 'btn-primary');
                            }
                        }
                        
                        function validateManualShipment() {
                            const method = document.querySelector('input[name="shipment_method"]:checked').value;
                            if (method === 'manual') {
                                const trackingId = document.getElementById('tracking_number').value.trim();
                                if (!trackingId) {
                                    alert('Tracking ID is required for manual shipments.');
                                    return false;
                                }
                            } else {
                                return confirm('Are you sure you want to generate a Shiprocket shipment? This will assign a courier and create an AWB.');
                            }
                            return true;
                        }
                    </script>
                    @elseif ($order->status === 'shipped')
                    <button type="submit" name="status" value="delivered" class="btn btn-success w-100 mb-2">Mark Delivered</button>
                    @endif
                </form>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5>Customer & Shipping</h5>
            </div>
            <div class="card-body">
                <p><strong>Name:</strong> {{ $order->user?->name ?? 'Guest' }}</p>
                <p><strong>Email:</strong> {{ $order->user?->email ?? 'N/A' }}</p>
                <hr>
                <p><strong>Shipping Address:</strong><br>
                    {{ $order->shipping_address['name'] ?? '' }}<br>
                    @if(!empty($order->shipping_address['door_number'])){{ $order->shipping_address['door_number'] }}, @endif{{ $order->shipping_address['address'] ?? '' }}<br>
                    {{ $order->shipping_address['city'] ?? '' }}, {{ $order->shipping_address['pincode'] ?? '' }}<br>
                    {{ $order->shipping_address['state'] ?? '' }}
                </p>
                <hr>
                <p><strong>Billing Address:</strong><br>
                    @if(empty($order->billing_address) || (isset($order->billing_address['name']) && $order->billing_address == $order->shipping_address))
                        <span class="text-muted small">Same as shipping address</span>
                    @else
                        {{ $order->billing_address['name'] ?? '' }}<br>
                        @if(!empty($order->billing_address['door_number'])){{ $order->billing_address['door_number'] }}, @endif{{ $order->billing_address['address'] ?? '' }}<br>
                        {{ $order->billing_address['city'] ?? '' }}, {{ $order->billing_address['pincode'] ?? '' }}<br>
                        {{ $order->billing_address['state'] ?? '' }}
                    @endif
                </p>
                @if($order->tracking_number)
                <hr>
                <p class="mb-0"><strong>Tracking Info:</strong><br>
                    <strong>ID:</strong> {{ $order->tracking_number }}<br>
                    @if($order->tracking_link)
                    <strong>Link:</strong> <a href="{{ $order->tracking_link }}" target="_blank" style="display:inline; background-color:transparent; color:#0d6efd !important; padding:0; font-size:inherit; font-weight:normal; text-decoration:underline !important;">{{ $order->tracking_link }}</a>
                    @endif
                </p>
                @endif
            </div>
        </div>
    </div>
</div>

@push('scripts')
@endpush
@endsection